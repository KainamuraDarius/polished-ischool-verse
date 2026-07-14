<?php

declare(strict_types=1);

namespace ISchoolNotes\Repositories;

use PDO;
use RuntimeException;

final class AssignmentRepository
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

    public function teacherAssignments(int $teacherId): array
    {
        return $this->fetchAll(
            "SELECT assignments.id, assignments.title, assignments.status, assignments.available_from, assignments.due_at, assignments.created_at,
                    assignments.learning_group_id,
                    subjects.name AS subject_name,
                    subjects.code AS subject_code,
                    learning_groups.display_name AS class_name,
                    COUNT(DISTINCT student_learning_groups.student_id) AS learner_count,
                    COUNT(DISTINCT student_answers.student_id) FILTER (WHERE student_answers.status = 'submitted') AS submitted_count
             FROM assignments
             INNER JOIN subjects ON subjects.id = assignments.subject_id
             LEFT JOIN learning_groups ON learning_groups.id = assignments.learning_group_id
             LEFT JOIN student_learning_groups
                ON student_learning_groups.learning_group_id = assignments.learning_group_id
               AND student_learning_groups.status = 'active'
             LEFT JOIN student_answers ON student_answers.assignment_id = assignments.id
             WHERE assignments.teacher_id = :teacher_id
             GROUP BY assignments.id, subjects.name, subjects.code, learning_groups.display_name
             ORDER BY assignments.created_at DESC",
            ['teacher_id' => $teacherId]
        );
    }

    public function publishedAssignmentsForStudent(int $studentId): array
    {
        return $this->fetchAll(
            "SELECT assignments.id, assignments.title, assignments.available_from, assignments.due_at, assignments.status,
                    assignments.allow_late_submissions,
                    subjects.name AS subject_name,
                    learning_groups.display_name AS class_name,
                    COALESCE(MAX(student_answers.status), 'not_started') AS answer_status,
                    CASE
                        WHEN EXISTS (
                            SELECT 1
                            FROM student_answers submitted_answers
                            WHERE submitted_answers.assignment_id = assignments.id
                              AND submitted_answers.student_id = :student_id
                              AND submitted_answers.status = 'submitted'
                        ) THEN 'submitted'
                        WHEN assignments.available_from IS NOT NULL AND assignments.available_from > NOW() THEN 'scheduled'
                        WHEN assignments.due_at IS NOT NULL
                         AND assignments.due_at <= NOW()
                         AND assignments.allow_late_submissions = FALSE THEN 'closed'
                        ELSE 'open'
                    END AS availability_status
             FROM assignments
             INNER JOIN subjects ON subjects.id = assignments.subject_id
             LEFT JOIN learning_groups ON learning_groups.id = assignments.learning_group_id
             LEFT JOIN student_answers
                ON student_answers.assignment_id = assignments.id
               AND student_answers.student_id = :student_id
             WHERE assignments.status = 'published'
               AND (
                    assignments.learning_group_id IS NULL
                    OR assignments.learning_group_id IN (
                        SELECT learning_group_id
                        FROM student_learning_groups
                        WHERE student_id = :student_id
                          AND status = 'active'
                   )
               )
             GROUP BY assignments.id, subjects.name, learning_groups.display_name
             ORDER BY assignments.available_from NULLS FIRST, assignments.due_at NULLS LAST, assignments.created_at DESC",
            ['student_id' => $studentId]
        );
    }

    public function activeGroupsForStudent(int $studentId): array
    {
        return $this->fetchAll(
            "SELECT learning_groups.id,
                    learning_groups.display_name,
                    learning_groups.senior_level,
                    learning_groups.stream
             FROM student_learning_groups
             INNER JOIN learning_groups
                ON learning_groups.id = student_learning_groups.learning_group_id
               AND learning_groups.status = 'active'
             WHERE student_learning_groups.student_id = :student_id
               AND student_learning_groups.status = 'active'
             ORDER BY learning_groups.senior_level, learning_groups.stream",
            ['student_id' => $studentId]
        );
    }

    public function createAssignment(int $teacherId, array $data): int
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO assignments
                    (teacher_id, subject_id, learning_group_id, title, instructions, available_from, due_at, status, grading_schema)
                 VALUES
                    (:teacher_id, :subject_id, :learning_group_id, :title, :instructions, :available_from, :due_at, :status, :grading_schema)
                 RETURNING id"
            );
            $stmt->execute([
                'teacher_id' => $teacherId,
                'subject_id' => $data['subject_id'],
                'learning_group_id' => $data['learning_group_id'] ?? null,
                'title' => $data['title'],
                'instructions' => json_encode(['text' => $data['instructions']], JSON_THROW_ON_ERROR),
                'available_from' => $data['available_from'] ?: null,
                'due_at' => $data['due_at'] ?: null,
                'status' => $data['status'],
                'grading_schema' => json_encode(['total' => $data['total_score']], JSON_THROW_ON_ERROR),
            ]);

            $assignmentId = (int) $stmt->fetchColumn();

            $question = $this->db->prepare(
                "INSERT INTO assignment_questions
                    (assignment_id, prompt, sort_order, max_score, settings)
                 VALUES
                    (:assignment_id, :prompt, :sort_order, :max_score, :settings)"
            );

            foreach ($data['questions'] as $index => $item) {
                $question->execute([
                    'assignment_id' => $assignmentId,
                    'prompt' => json_encode(['text' => $item['prompt']], JSON_THROW_ON_ERROR),
                    'sort_order' => $index + 1,
                    'max_score' => $item['max_score'],
                    'settings' => json_encode(['answer_modes' => ['text', 'annotation', 'upload']], JSON_THROW_ON_ERROR),
                ]);
            }

            $this->db->commit();
            return $assignmentId;
        } catch (\Throwable $throwable) {
            $this->db->rollBack();
            throw $throwable;
        }
    }

    public function updateAssignment(int $assignmentId, int $teacherId, array $data): void
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "UPDATE assignments
                 SET subject_id = :subject_id,
                     learning_group_id = :learning_group_id,
                     title = :title,
                     instructions = :instructions,
                     available_from = :available_from,
                     due_at = :due_at,
                     status = :status,
                     grading_schema = :grading_schema,
                     updated_at = NOW()
                 WHERE id = :assignment_id
                   AND teacher_id = :teacher_id"
            );
            $stmt->execute([
                'assignment_id' => $assignmentId,
                'teacher_id' => $teacherId,
                'subject_id' => $data['subject_id'],
                'learning_group_id' => $data['learning_group_id'] ?? null,
                'title' => $data['title'],
                'instructions' => json_encode(['text' => $data['instructions']], JSON_THROW_ON_ERROR),
                'available_from' => $data['available_from'] ?: null,
                'due_at' => $data['due_at'] ?: null,
                'status' => $data['status'],
                'grading_schema' => json_encode(['total' => $data['total_score']], JSON_THROW_ON_ERROR),
            ]);

            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('Assignment not found.');
            }

            $this->saveQuestions($assignmentId, $data['questions']);

            $this->db->commit();
        } catch (\Throwable $throwable) {
            $this->db->rollBack();
            throw $throwable;
        }
    }

    public function archiveAssignment(int $assignmentId, int $teacherId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE assignments
             SET status = 'archived',
                 updated_at = NOW()
             WHERE id = :assignment_id
               AND teacher_id = :teacher_id
               AND status <> 'archived'"
        );
        $stmt->execute([
            'assignment_id' => $assignmentId,
            'teacher_id' => $teacherId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function findForTeacher(int $assignmentId, int $teacherId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT assignments.*, subjects.name AS subject_name, subjects.code AS subject_code,
                    learning_groups.display_name AS class_name,
                    learning_groups.senior_level,
                    learning_groups.stream
             FROM assignments
             INNER JOIN subjects ON subjects.id = assignments.subject_id
             LEFT JOIN learning_groups ON learning_groups.id = assignments.learning_group_id
             WHERE assignments.id = :assignment_id AND assignments.teacher_id = :teacher_id
             LIMIT 1"
        );
        $stmt->execute([
            'assignment_id' => $assignmentId,
            'teacher_id' => $teacherId,
        ]);

        $assignment = $stmt->fetch();
        return is_array($assignment) ? $assignment : null;
    }

    public function findPublishedForStudent(int $assignmentId, int $studentId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT assignments.*, subjects.name AS subject_name, subjects.code AS subject_code,
                    learning_groups.display_name AS class_name
             FROM assignments
             INNER JOIN subjects ON subjects.id = assignments.subject_id
             LEFT JOIN learning_groups ON learning_groups.id = assignments.learning_group_id
             WHERE assignments.id = :assignment_id
               AND assignments.status = 'published'
               AND (
                    assignments.learning_group_id IS NULL
                    OR assignments.learning_group_id IN (
                        SELECT learning_group_id
                        FROM student_learning_groups
                        WHERE student_id = :student_id
                          AND status = 'active'
                    )
               )
             LIMIT 1"
        );
        $stmt->execute([
            'assignment_id' => $assignmentId,
            'student_id' => $studentId,
        ]);

        $assignment = $stmt->fetch();
        return is_array($assignment) ? $assignment : null;
    }

    public function startsInFuture(array $assignment): bool
    {
        return ! empty($assignment['available_from']) && (int) strtotime((string) $assignment['available_from']) > time();
    }

    public function hasClosed(array $assignment): bool
    {
        $allowLate = filter_var($assignment['allow_late_submissions'] ?? false, FILTER_VALIDATE_BOOL);

        if (empty($assignment['due_at']) || $allowLate) {
            return false;
        }

        return (int) strtotime((string) $assignment['due_at']) <= time();
    }

    public function findPublished(int $assignmentId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT assignments.*, subjects.name AS subject_name, subjects.code AS subject_code
             FROM assignments
             INNER JOIN subjects ON subjects.id = assignments.subject_id
             WHERE assignments.id = :assignment_id AND assignments.status = 'published'
             LIMIT 1"
        );
        $stmt->execute(['assignment_id' => $assignmentId]);

        $assignment = $stmt->fetch();
        return is_array($assignment) ? $assignment : null;
    }

    public function questions(int $assignmentId): array
    {
        return $this->fetchAll(
            "SELECT *
             FROM assignment_questions
             WHERE assignment_id = :assignment_id
             ORDER BY sort_order ASC, id ASC",
            ['assignment_id' => $assignmentId]
        );
    }

    private function saveQuestions(int $assignmentId, array $questions): void
    {
        $update = $this->db->prepare(
            "UPDATE assignment_questions
             SET prompt = :prompt,
                 sort_order = :sort_order,
                 max_score = :max_score,
                 updated_at = NOW()
             WHERE id = :question_id
               AND assignment_id = :assignment_id"
        );

        $insert = $this->db->prepare(
            "INSERT INTO assignment_questions
                (assignment_id, prompt, sort_order, max_score, settings)
             VALUES
                (:assignment_id, :prompt, :sort_order, :max_score, :settings)"
        );

        foreach ($questions as $index => $item) {
            $params = [
                'assignment_id' => $assignmentId,
                'prompt' => json_encode(['text' => $item['prompt']], JSON_THROW_ON_ERROR),
                'sort_order' => $index + 1,
                'max_score' => $item['max_score'],
            ];

            if ((int) ($item['id'] ?? 0) > 0) {
                $update->execute([
                    ...$params,
                    'question_id' => (int) $item['id'],
                ]);
                continue;
            }

            $insert->execute([
                ...$params,
                'settings' => json_encode(['answer_modes' => ['text', 'annotation', 'upload']], JSON_THROW_ON_ERROR),
            ]);
        }
    }

    public function ensureAnswer(int $assignmentId, int $questionId, int $studentId): array
    {
        $stmt = $this->db->prepare(
            "INSERT INTO student_answers (assignment_id, question_id, student_id, content, canvas_state)
             VALUES (:assignment_id, :question_id, :student_id, '{}', '{}')
             ON CONFLICT (question_id, student_id) DO NOTHING"
        );
        $stmt->execute([
            'assignment_id' => $assignmentId,
            'question_id' => $questionId,
            'student_id' => $studentId,
        ]);

        $answer = $this->answerForStudent($assignmentId, $questionId, $studentId);
        if ($answer === null) {
            throw new RuntimeException('Could not create or find learner answer.');
        }

        return $answer;
    }

    public function answerForStudent(int $assignmentId, int $questionId, int $studentId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM student_answers
             WHERE assignment_id = :assignment_id
               AND question_id = :question_id
               AND student_id = :student_id
             LIMIT 1"
        );
        $stmt->execute([
            'assignment_id' => $assignmentId,
            'question_id' => $questionId,
            'student_id' => $studentId,
        ]);

        $answer = $stmt->fetch();
        return is_array($answer) ? $answer : null;
    }

    public function saveAnswer(int $answerId, int $studentId, array $content, array $canvasState): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE student_answers
             SET content = :content,
                 canvas_state = :canvas_state,
                 autosave_revision = autosave_revision + 1,
                 updated_at = NOW()
             WHERE id = :id
               AND student_id = :student_id
               AND status <> 'submitted'"
        );

        $stmt->execute([
            'id' => $answerId,
            'student_id' => $studentId,
            'content' => json_encode($content, JSON_THROW_ON_ERROR),
            'canvas_state' => json_encode($canvasState, JSON_THROW_ON_ERROR),
        ]);

        return $stmt->rowCount() > 0;
    }

    public function submitAnswer(int $answerId, int $studentId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE student_answers
             SET status = 'submitted',
                 submitted_at = COALESCE(submitted_at, NOW()),
                 locked_at = COALESCE(locked_at, NOW()),
                 updated_at = NOW()
             WHERE id = :id
               AND student_id = :student_id
               AND status <> 'submitted'"
        );
        $stmt->execute([
            'id' => $answerId,
            'student_id' => $studentId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function isSubmitted(int $assignmentId, int $studentId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) > 0
             FROM student_answers
             WHERE assignment_id = :assignment_id
               AND student_id = :student_id
               AND status = 'submitted'"
        );
        $stmt->execute([
            'assignment_id' => $assignmentId,
            'student_id' => $studentId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function submittedAnswersForTeacher(int $teacherId, int $assignmentId): array
    {
        return $this->fetchAll(
            "SELECT student_answers.*, users.full_name AS student_name, users.school_login_id,
                    assignment_questions.prompt, assignment_questions.max_score,
                    (
                        SELECT COUNT(*)
                        FROM attachments
                        INNER JOIN student_answers evidence_answers
                           ON attachments.target_type = 'student_answer'
                          AND attachments.target_id = evidence_answers.id
                        WHERE evidence_answers.assignment_id = student_answers.assignment_id
                          AND evidence_answers.student_id = student_answers.student_id
                    ) AS submission_attachment_count
             FROM student_answers
             INNER JOIN assignments ON assignments.id = student_answers.assignment_id
             INNER JOIN assignment_questions ON assignment_questions.id = student_answers.question_id
             INNER JOIN users ON users.id = student_answers.student_id
             WHERE assignments.teacher_id = :teacher_id
               AND assignments.id = :assignment_id
               AND student_answers.status = 'submitted'
             ORDER BY student_answers.submitted_at ASC",
            [
                'teacher_id' => $teacherId,
                'assignment_id' => $assignmentId,
            ]
        );
    }

    public function findAnswerForTeacher(int $answerId, int $teacherId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT student_answers.*,
                    users.full_name AS student_name,
                    users.school_login_id,
                    assignments.title AS assignment_title,
                    assignments.id AS assignment_id,
                    subjects.name AS subject_name,
                    assignment_questions.prompt,
                    assignment_questions.max_score
             FROM student_answers
             INNER JOIN assignments ON assignments.id = student_answers.assignment_id
             INNER JOIN subjects ON subjects.id = assignments.subject_id
             INNER JOIN assignment_questions ON assignment_questions.id = student_answers.question_id
             INNER JOIN users ON users.id = student_answers.student_id
             WHERE student_answers.id = :answer_id
               AND assignments.teacher_id = :teacher_id
               AND student_answers.status = 'submitted'
             LIMIT 1"
        );
        $stmt->execute([
            'answer_id' => $answerId,
            'teacher_id' => $teacherId,
        ]);

        $answer = $stmt->fetch();
        return is_array($answer) ? $answer : null;
    }

    public function teacherAnnotationForAnswer(int $answerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT annotation_data
             FROM annotations
             WHERE target_type = 'student_answer'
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
             WHERE grades.target_type = 'student_answer'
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
                    ('student_answer', :answer_id, :teacher_id, 'teacher', 'marking', :annotation_data, '{}', 1)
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
                    ('student_answer', :answer_id, :teacher_id, :student_id, :comment, TRUE)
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
                    ('student_answer', :answer_id, :student_id, :teacher_id, :score, :max_score, 'released', :feedback_id)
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

    private function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
