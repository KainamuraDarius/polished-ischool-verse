<?php

declare(strict_types=1);

namespace ISchoolNotes\Repositories;

use PDO;
use RuntimeException;

final class ExamRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function subjects(): array
    {
        return $this->fetchAll(
            "SELECT id, code, name, department
             FROM subjects
             WHERE is_active = TRUE
             ORDER BY name"
        );
    }

    public function teacherExams(int $teacherId): array
    {
        return $this->fetchAll(
            "SELECT exams.id, exams.title, exams.status, exams.duration_minutes, exams.starts_at, exams.ends_at, exams.created_at,
                    exams.learning_group_id,
                    subjects.name AS subject_name,
                    subjects.code AS subject_code,
                    learning_groups.display_name AS class_name,
                    COUNT(DISTINCT student_learning_groups.student_id) AS learner_count,
                    COUNT(DISTINCT exam_answers.student_id) FILTER (
                        WHERE exam_answers.status = 'submitted'
                           OR exam_answers.submitted_at IS NOT NULL
                           OR exam_answers.locked_at IS NOT NULL
                    ) AS submitted_count,
                    COUNT(DISTINCT student_learning_groups.student_id) FILTER (
                        WHERE exams.ends_at IS NOT NULL
                          AND exams.ends_at <= NOW()
                          AND NOT EXISTS (
                            SELECT 1
                            FROM exam_answers learner_answers
                            WHERE learner_answers.exam_id = exams.id
                              AND learner_answers.student_id = student_learning_groups.student_id
                          )
                    ) AS missed_count
             FROM exams
             INNER JOIN subjects ON subjects.id = exams.subject_id
             LEFT JOIN learning_groups ON learning_groups.id = exams.learning_group_id
             LEFT JOIN student_learning_groups
                ON student_learning_groups.learning_group_id = exams.learning_group_id
               AND student_learning_groups.status = 'active'
             LEFT JOIN exam_answers ON exam_answers.exam_id = exams.id
             WHERE exams.teacher_id = :teacher_id
             GROUP BY exams.id, subjects.name, subjects.code, learning_groups.display_name
             ORDER BY exams.created_at DESC",
            ['teacher_id' => $teacherId]
        );
    }

    public function publishedExamsForStudent(int $studentId): array
    {
        return $this->fetchAll(
            "SELECT *
             FROM (
                SELECT exams.id, exams.title, exams.duration_minutes, exams.starts_at, exams.ends_at, exams.created_at,
                        subjects.name AS subject_name,
                        COALESCE(MAX(exam_answers.status), 'not_started') AS answer_status,
                        CASE
                            WHEN EXISTS (
                                SELECT 1
                            FROM exam_answers submitted_answers
                            WHERE submitted_answers.exam_id = exams.id
                              AND submitted_answers.student_id = :student_id
                              AND (
                                  submitted_answers.status = 'submitted'
                                  OR submitted_answers.submitted_at IS NOT NULL
                                  OR submitted_answers.locked_at IS NOT NULL
                              )
                            ) THEN 'submitted'
                            WHEN exams.starts_at IS NOT NULL AND exams.starts_at > NOW() THEN 'scheduled'
                            WHEN exams.ends_at IS NOT NULL
                             AND exams.ends_at <= NOW()
                             AND NOT EXISTS (
                                SELECT 1
                                FROM exam_answers started_answers
                                WHERE started_answers.exam_id = exams.id
                                  AND started_answers.student_id = :student_id
                             ) THEN 'missed'
                            WHEN exams.ends_at IS NOT NULL AND exams.ends_at <= NOW() THEN 'closed'
                            ELSE 'open'
                        END AS availability_status
                 FROM exams
                 INNER JOIN subjects ON subjects.id = exams.subject_id
                 LEFT JOIN exam_answers
                    ON exam_answers.exam_id = exams.id
                   AND exam_answers.student_id = :student_id
                 WHERE exams.status = 'published'
                   AND (
                        exams.learning_group_id IS NULL
                        OR exams.learning_group_id IN (
                            SELECT learning_group_id
                            FROM student_learning_groups
                            WHERE student_id = :student_id
                              AND status = 'active'
                        )
                   )
                 GROUP BY exams.id, subjects.name
             ) AS visible_exams
             ORDER BY
                CASE visible_exams.availability_status
                    WHEN 'open' THEN 1
                    WHEN 'scheduled' THEN 2
                    WHEN 'submitted' THEN 3
                    WHEN 'missed' THEN 4
                    ELSE 5
                END,
                visible_exams.starts_at ASC NULLS LAST,
                visible_exams.created_at DESC",
            ['student_id' => $studentId]
        );
    }

    public function createExam(int $teacherId, array $data): int
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO exams
                    (teacher_id, subject_id, learning_group_id, title, instructions, starts_at, ends_at, duration_minutes,
                     status, randomize_questions, fullscreen_required, rules)
                 VALUES
                    (:teacher_id, :subject_id, :learning_group_id, :title, :instructions, :starts_at, :ends_at, :duration_minutes,
                     :status, FALSE, :fullscreen_required, :rules)
                 RETURNING id"
            );
            $stmt->execute([
                'teacher_id' => $teacherId,
                'subject_id' => $data['subject_id'],
                'learning_group_id' => $data['learning_group_id'] ?? null,
                'title' => $data['title'],
                'instructions' => json_encode(['text' => $data['instructions']], JSON_THROW_ON_ERROR),
                'starts_at' => $data['starts_at'] ?: null,
                'ends_at' => $data['ends_at'] ?: null,
                'duration_minutes' => $data['duration_minutes'],
                'status' => $data['status'],
                'fullscreen_required' => $data['fullscreen_required'],
                'rules' => json_encode([
                    'autosave' => true,
                    'autosubmit' => true,
                    'resume_after_interruption' => true,
                    'total_score' => $data['total_score'],
                ], JSON_THROW_ON_ERROR),
            ]);

            $examId = (int) $stmt->fetchColumn();

            $question = $this->db->prepare(
                "INSERT INTO exam_questions
                    (exam_id, prompt, sort_order, max_score, settings)
                 VALUES
                    (:exam_id, :prompt, :sort_order, :max_score, :settings)"
            );

            foreach ($data['questions'] as $index => $item) {
                $question->execute([
                    'exam_id' => $examId,
                    'prompt' => json_encode(['text' => $item['prompt']], JSON_THROW_ON_ERROR),
                    'sort_order' => $index + 1,
                    'max_score' => $item['max_score'],
                    'settings' => json_encode($item['settings'] ?? ['answer_modes' => ['text', 'annotation']], JSON_THROW_ON_ERROR),
                ]);
            }

            $this->db->commit();
            return $examId;
        } catch (\Throwable $throwable) {
            $this->db->rollBack();
            throw $throwable;
        }
    }

    public function updateExam(int $examId, int $teacherId, array $data): void
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "UPDATE exams
                 SET subject_id = :subject_id,
                     learning_group_id = :learning_group_id,
                     title = :title,
                     instructions = :instructions,
                     starts_at = :starts_at,
                     ends_at = :ends_at,
                     duration_minutes = :duration_minutes,
                     status = :status,
                     fullscreen_required = :fullscreen_required,
                     rules = :rules,
                     updated_at = NOW()
                 WHERE id = :exam_id
                   AND teacher_id = :teacher_id"
            );
            $stmt->execute([
                'exam_id' => $examId,
                'teacher_id' => $teacherId,
                'subject_id' => $data['subject_id'],
                'learning_group_id' => $data['learning_group_id'] ?? null,
                'title' => $data['title'],
                'instructions' => json_encode(['text' => $data['instructions']], JSON_THROW_ON_ERROR),
                'starts_at' => $data['starts_at'] ?: null,
                'ends_at' => $data['ends_at'] ?: null,
                'duration_minutes' => $data['duration_minutes'],
                'status' => $data['status'],
                'fullscreen_required' => $data['fullscreen_required'],
                'rules' => json_encode([
                    'autosave' => true,
                    'autosubmit' => true,
                    'resume_after_interruption' => true,
                    'total_score' => $data['total_score'],
                ], JSON_THROW_ON_ERROR),
            ]);

            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('Exam not found.');
            }

            $this->saveQuestions($examId, $data['questions']);

            $this->db->commit();
        } catch (\Throwable $throwable) {
            $this->db->rollBack();
            throw $throwable;
        }
    }

    public function archiveExam(int $examId, int $teacherId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE exams
             SET status = 'archived',
                 updated_at = NOW()
             WHERE id = :exam_id
               AND teacher_id = :teacher_id
               AND status <> 'archived'"
        );
        $stmt->execute([
            'exam_id' => $examId,
            'teacher_id' => $teacherId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function findForTeacher(int $examId, int $teacherId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT exams.*, subjects.name AS subject_name, subjects.code AS subject_code,
                    learning_groups.display_name AS class_name,
                    learning_groups.senior_level,
                    learning_groups.stream,
                    (
                        SELECT COUNT(DISTINCT submitted_answers.student_id)
                        FROM exam_answers submitted_answers
                        WHERE submitted_answers.exam_id = exams.id
                          AND (
                              submitted_answers.status = 'submitted'
                              OR submitted_answers.submitted_at IS NOT NULL
                              OR submitted_answers.locked_at IS NOT NULL
                          )
                    ) AS submitted_count
             FROM exams
             INNER JOIN subjects ON subjects.id = exams.subject_id
             LEFT JOIN learning_groups ON learning_groups.id = exams.learning_group_id
             WHERE exams.id = :exam_id AND exams.teacher_id = :teacher_id
             LIMIT 1"
        );
        $stmt->execute([
            'exam_id' => $examId,
            'teacher_id' => $teacherId,
        ]);

        $exam = $stmt->fetch();
        return is_array($exam) ? $exam : null;
    }

    public function findPublishedForStudent(int $examId, int $studentId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT exams.*, subjects.name AS subject_name, subjects.code AS subject_code,
                    learning_groups.display_name AS class_name
             FROM exams
             INNER JOIN subjects ON subjects.id = exams.subject_id
             LEFT JOIN learning_groups ON learning_groups.id = exams.learning_group_id
             WHERE exams.id = :exam_id
               AND exams.status = 'published'
               AND (
                    exams.learning_group_id IS NULL
                    OR exams.learning_group_id IN (
                        SELECT learning_group_id
                        FROM student_learning_groups
                        WHERE student_id = :student_id
                          AND status = 'active'
                    )
               )
             LIMIT 1"
        );
        $stmt->execute([
            'exam_id' => $examId,
            'student_id' => $studentId,
        ]);

        $exam = $stmt->fetch();
        return is_array($exam) ? $exam : null;
    }

    public function findPublished(int $examId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT exams.*, subjects.name AS subject_name, subjects.code AS subject_code
             FROM exams
             INNER JOIN subjects ON subjects.id = exams.subject_id
             WHERE exams.id = :exam_id AND exams.status = 'published'
             LIMIT 1"
        );
        $stmt->execute(['exam_id' => $examId]);

        $exam = $stmt->fetch();
        return is_array($exam) ? $exam : null;
    }

    public function questions(int $examId): array
    {
        return $this->fetchAll(
            "SELECT *
             FROM exam_questions
             WHERE exam_id = :exam_id
             ORDER BY sort_order ASC, id ASC",
            ['exam_id' => $examId]
        );
    }

    public function submittedAttemptsForTeacher(int $teacherId, int $examId): array
    {
        return $this->fetchAll(
            "SELECT users.id AS student_id,
                    users.full_name AS student_name,
                    users.school_login_id,
                    COUNT(exam_answers.id) AS answered_count,
                    COUNT(grades.id) FILTER (WHERE grades.status = 'released') AS marked_count,
                    COALESCE(MAX(exam_answers.submitted_at), MAX(exam_answers.locked_at), MAX(exam_answers.updated_at)) AS submitted_at,
                    MAX(exam_answers.updated_at) AS updated_at
             FROM exam_answers
             INNER JOIN exams ON exams.id = exam_answers.exam_id
             INNER JOIN users ON users.id = exam_answers.student_id
             LEFT JOIN grades
                ON grades.target_type = 'exam_answer'
               AND grades.target_id = exam_answers.id
               AND grades.student_id = exam_answers.student_id
             WHERE exams.teacher_id = :teacher_id
               AND exams.id = :exam_id
               AND (
                    exam_answers.status = 'submitted'
                    OR exam_answers.submitted_at IS NOT NULL
                    OR exam_answers.locked_at IS NOT NULL
               )
             GROUP BY users.id, users.full_name, users.school_login_id
             ORDER BY submitted_at ASC NULLS LAST, users.full_name",
            [
                'teacher_id' => $teacherId,
                'exam_id' => $examId,
            ]
        );
    }

    public function answersForTeacherAttempt(int $teacherId, int $examId, int $studentId): array
    {
        return $this->fetchAll(
            "SELECT exam_answers.*,
                    exam_questions.prompt,
                    exam_questions.max_score,
                    exam_questions.sort_order,
                    exam_questions.settings,
                    users.full_name AS student_name,
                    users.school_login_id,
                    exams.title AS exam_title,
                    exams.id AS exam_id,
                    subjects.name AS subject_name,
                    learning_groups.display_name AS class_name
             FROM exam_answers
             INNER JOIN exams ON exams.id = exam_answers.exam_id
             INNER JOIN subjects ON subjects.id = exams.subject_id
             LEFT JOIN learning_groups ON learning_groups.id = exams.learning_group_id
             INNER JOIN exam_questions ON exam_questions.id = exam_answers.question_id
             INNER JOIN users ON users.id = exam_answers.student_id
             WHERE exams.teacher_id = :teacher_id
               AND exams.id = :exam_id
               AND exam_answers.student_id = :student_id
               AND (
                    exam_answers.status = 'submitted'
                    OR exam_answers.submitted_at IS NOT NULL
                    OR exam_answers.locked_at IS NOT NULL
               )
             ORDER BY exam_questions.sort_order ASC, exam_questions.id ASC",
            [
                'teacher_id' => $teacherId,
                'exam_id' => $examId,
                'student_id' => $studentId,
            ]
        );
    }

    public function teacherAnnotationForAnswer(int $answerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT annotation_data
             FROM annotations
             WHERE target_type = 'exam_answer'
               AND target_id = :answer_id
               AND layer = 'teacher'
               AND sequence = 1
               AND is_voided = FALSE
             LIMIT 1"
        );
        $stmt->execute(['answer_id' => $answerId]);
        $annotation = $stmt->fetchColumn();

        if (! is_string($annotation) || $annotation === '') {
            return [];
        }

        $decoded = json_decode($annotation, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function gradeForAnswer(int $answerId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT grades.*, teacher_feedback.comment
             FROM grades
             LEFT JOIN teacher_feedback ON teacher_feedback.id = grades.feedback_id
             WHERE grades.target_type = 'exam_answer'
               AND grades.target_id = :answer_id
             LIMIT 1"
        );
        $stmt->execute(['answer_id' => $answerId]);
        $grade = $stmt->fetch();

        return is_array($grade) ? $grade : null;
    }

    public function saveTeacherMark(
        int $answerId,
        int $teacherId,
        int $studentId,
        array $annotationData,
        string $comment,
        float $score,
        float $maxScore
    ): void {
        $this->db->beginTransaction();

        try {
            $annotation = $this->db->prepare(
                "INSERT INTO annotations
                    (target_type, target_id, author_id, layer, tool, annotation_data, style, sequence)
                 VALUES
                    ('exam_answer', :answer_id, :teacher_id, 'teacher', 'marking', :annotation_data, '{}', 1)
                 ON CONFLICT (target_type, target_id, layer, sequence)
                 DO UPDATE SET
                    annotation_data = EXCLUDED.annotation_data,
                    updated_at = NOW(),
                    is_voided = FALSE"
            );
            $annotation->execute([
                'answer_id' => $answerId,
                'teacher_id' => $teacherId,
                'annotation_data' => json_encode($annotationData, JSON_THROW_ON_ERROR),
            ]);

            $feedback = $this->db->prepare(
                "INSERT INTO teacher_feedback
                    (target_type, target_id, teacher_id, student_id, comment, visible_to_student)
                 VALUES
                    ('exam_answer', :answer_id, :teacher_id, :student_id, :comment, TRUE)
                 RETURNING id"
            );
            $feedback->execute([
                'answer_id' => $answerId,
                'teacher_id' => $teacherId,
                'student_id' => $studentId,
                'comment' => $comment,
            ]);
            $feedbackId = (int) $feedback->fetchColumn();

            $grade = $this->db->prepare(
                "INSERT INTO grades
                    (target_type, target_id, student_id, teacher_id, score, max_score, status, feedback_id)
                 VALUES
                    ('exam_answer', :answer_id, :student_id, :teacher_id, :score, :max_score, 'released', :feedback_id)
                 ON CONFLICT (target_type, target_id, student_id)
                 DO UPDATE SET
                    teacher_id = EXCLUDED.teacher_id,
                    score = EXCLUDED.score,
                    max_score = EXCLUDED.max_score,
                    status = 'released',
                    feedback_id = EXCLUDED.feedback_id,
                    updated_at = NOW()"
            );
            $grade->execute([
                'answer_id' => $answerId,
                'student_id' => $studentId,
                'teacher_id' => $teacherId,
                'score' => $score,
                'max_score' => $maxScore,
                'feedback_id' => $feedbackId,
            ]);

            $this->db->commit();
        } catch (\Throwable $throwable) {
            $this->db->rollBack();
            throw $throwable;
        }
    }

    private function saveQuestions(int $examId, array $questions): void
    {
        $update = $this->db->prepare(
            "UPDATE exam_questions
             SET prompt = :prompt,
                 sort_order = :sort_order,
                 max_score = :max_score,
                 settings = :settings,
                 updated_at = NOW()
             WHERE id = :question_id
               AND exam_id = :exam_id"
        );

        $insert = $this->db->prepare(
            "INSERT INTO exam_questions
                (exam_id, prompt, sort_order, max_score, settings)
             VALUES
                (:exam_id, :prompt, :sort_order, :max_score, :settings)"
        );

        foreach ($questions as $index => $item) {
            $params = [
                'exam_id' => $examId,
                'prompt' => json_encode(['text' => $item['prompt']], JSON_THROW_ON_ERROR),
                'sort_order' => $index + 1,
                'max_score' => $item['max_score'],
                'settings' => json_encode($item['settings'] ?? ['answer_modes' => ['text', 'annotation']], JSON_THROW_ON_ERROR),
            ];

            if ((int) ($item['id'] ?? 0) > 0) {
                $update->execute([
                    'exam_id' => $params['exam_id'],
                    'prompt' => $params['prompt'],
                    'sort_order' => $params['sort_order'],
                    'max_score' => $params['max_score'],
                    'question_id' => (int) $item['id'],
                    'settings' => $params['settings'],
                ]);
                continue;
            }

            $insert->execute([
                ...$params,
            ]);
        }
    }

    public function ensureAnswer(int $examId, int $questionId, int $studentId): array
    {
        $stmt = $this->db->prepare(
            "INSERT INTO exam_answers
                (exam_id, question_id, student_id, content, annotation_snapshot, started_at, saved_at)
             VALUES
                (:exam_id, :question_id, :student_id, '{}', '{}', NOW(), NOW())
             ON CONFLICT (question_id, student_id) DO NOTHING"
        );
        $stmt->execute([
            'exam_id' => $examId,
            'question_id' => $questionId,
            'student_id' => $studentId,
        ]);

        $answer = $this->answerForStudent($examId, $questionId, $studentId);
        if ($answer === null) {
            throw new RuntimeException('Could not create or find exam answer.');
        }

        return $answer;
    }

    public function answerForStudent(int $examId, int $questionId, int $studentId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM exam_answers
             WHERE exam_id = :exam_id
               AND question_id = :question_id
               AND student_id = :student_id
             LIMIT 1"
        );
        $stmt->execute([
            'exam_id' => $examId,
            'question_id' => $questionId,
            'student_id' => $studentId,
        ]);

        $answer = $stmt->fetch();
        return is_array($answer) ? $answer : null;
    }

    public function answersForStudent(int $examId, int $studentId): array
    {
        return $this->fetchAll(
            "SELECT *
             FROM exam_answers
             WHERE exam_id = :exam_id AND student_id = :student_id
             ORDER BY question_id ASC",
            [
                'exam_id' => $examId,
                'student_id' => $studentId,
            ]
        );
    }

    public function saveAnswer(int $answerId, int $studentId, array $content, array $annotation): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE exam_answers
             SET content = :content,
                 annotation_snapshot = :annotation_snapshot,
                 autosave_revision = autosave_revision + 1,
                 saved_at = NOW(),
                 updated_at = NOW()
             WHERE id = :id
               AND student_id = :student_id
               AND status <> 'submitted'"
        );
        $stmt->execute([
            'id' => $answerId,
            'student_id' => $studentId,
            'content' => json_encode($content, JSON_THROW_ON_ERROR),
            'annotation_snapshot' => json_encode($annotation, JSON_THROW_ON_ERROR),
        ]);

        return $stmt->rowCount() > 0;
    }

    public function submitExam(int $examId, int $studentId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE exam_answers
             SET status = 'submitted',
                 submitted_at = COALESCE(submitted_at, NOW()),
                 locked_at = COALESCE(locked_at, NOW()),
                 saved_at = NOW(),
                 updated_at = NOW()
             WHERE exam_id = :exam_id
               AND student_id = :student_id
               AND status <> 'submitted'"
        );
        $stmt->execute([
            'exam_id' => $examId,
            'student_id' => $studentId,
        ]);
    }

    public function submitExpiredAttemptsForStudent(int $studentId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE exam_answers
             SET status = 'submitted',
                 submitted_at = COALESCE(exam_answers.submitted_at, exams.ends_at, NOW()),
                 locked_at = COALESCE(exam_answers.locked_at, exams.ends_at, NOW()),
                 saved_at = NOW(),
                 updated_at = NOW()
             FROM exams
             WHERE exam_answers.exam_id = exams.id
               AND exam_answers.student_id = :student_id
               AND exam_answers.status <> 'submitted'
               AND exams.status = 'published'
               AND exams.ends_at IS NOT NULL
               AND exams.ends_at <= NOW()"
        );
        $stmt->execute(['student_id' => $studentId]);
    }

    public function submitExpiredAttemptsForTeacher(int $teacherId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE exam_answers
             SET status = 'submitted',
                 submitted_at = COALESCE(exam_answers.submitted_at, exams.ends_at, NOW()),
                 locked_at = COALESCE(exam_answers.locked_at, exams.ends_at, NOW()),
                 saved_at = NOW(),
                 updated_at = NOW()
             FROM exams
             WHERE exam_answers.exam_id = exams.id
               AND exams.teacher_id = :teacher_id
               AND exam_answers.status <> 'submitted'
               AND exams.status = 'published'
               AND exams.ends_at IS NOT NULL
               AND exams.ends_at <= NOW()"
        );
        $stmt->execute(['teacher_id' => $teacherId]);
    }

    public function startsInFuture(array $exam): bool
    {
        return ! empty($exam['starts_at']) && (int) strtotime((string) $exam['starts_at']) > time();
    }

    public function hasEnded(array $exam): bool
    {
        return ! empty($exam['ends_at']) && (int) strtotime((string) $exam['ends_at']) <= time();
    }

    public function startedAt(int $examId, int $studentId): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT MIN(started_at)
             FROM exam_answers
             WHERE exam_id = :exam_id AND student_id = :student_id"
        );
        $stmt->execute([
            'exam_id' => $examId,
            'student_id' => $studentId,
        ]);

        $startedAt = $stmt->fetchColumn();
        return is_string($startedAt) && $startedAt !== '' ? $startedAt : null;
    }

    public function isSubmitted(int $examId, int $studentId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) > 0
             FROM exam_answers
             WHERE exam_id = :exam_id
               AND student_id = :student_id
               AND (
                    status = 'submitted'
                    OR submitted_at IS NOT NULL
                    OR locked_at IS NOT NULL
               )"
        );
        $stmt->execute([
            'exam_id' => $examId,
            'student_id' => $studentId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function remainingSeconds(array $exam, ?string $startedAt): int
    {
        $durationSeconds = max(60, (int) $exam['duration_minutes'] * 60);

        if ($startedAt === null) {
            $remaining = $durationSeconds;
        } else {
            $remaining = $durationSeconds - max(0, time() - (int) strtotime($startedAt));
        }

        if (! empty($exam['ends_at'])) {
            $remaining = min($remaining, (int) strtotime((string) $exam['ends_at']) - time());
        }

        return max(0, $remaining);
    }

    private function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
