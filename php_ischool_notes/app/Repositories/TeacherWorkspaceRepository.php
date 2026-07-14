<?php

declare(strict_types=1);

namespace ISchoolNotes\Repositories;

use PDO;

final class TeacherWorkspaceRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function classes(int $teacherId): array
    {
        return $this->fetchAll(
            "SELECT teacher_class_subjects.id,
                    teacher_class_subjects.subject_id,
                    teacher_class_subjects.learning_group_id,
                    subjects.code,
                    subjects.name,
                    subjects.department,
                    learning_groups.display_name,
                    learning_groups.senior_level,
                    learning_groups.stream,
                    COUNT(DISTINCT chapters.id) AS chapter_count,
                    COUNT(DISTINCT topics.id) AS topic_count,
                    COUNT(DISTINCT notes.id) AS note_count,
                    COUNT(DISTINCT assignments.id) AS assignment_count,
                    COUNT(DISTINCT exams.id) AS exam_count,
                    COUNT(DISTINCT student_learning_groups.student_id) AS learner_count,
                    GREATEST(
                        COALESCE(MAX(notes.updated_at), TIMESTAMPTZ 'epoch'),
                        COALESCE(MAX(assignments.updated_at), TIMESTAMPTZ 'epoch'),
                        COALESCE(MAX(exams.updated_at), TIMESTAMPTZ 'epoch')
                    ) AS last_activity_at,
                    learning_groups.display_name AS form_levels
             FROM teacher_class_subjects
             INNER JOIN subjects ON subjects.id = teacher_class_subjects.subject_id
             INNER JOIN learning_groups ON learning_groups.id = teacher_class_subjects.learning_group_id
             LEFT JOIN student_learning_groups
                ON student_learning_groups.learning_group_id = learning_groups.id
               AND student_learning_groups.status = 'active'
             LEFT JOIN chapters
                ON chapters.subject_id = subjects.id
               AND chapters.form_level = learning_groups.senior_level
             LEFT JOIN topics ON topics.chapter_id = chapters.id
             LEFT JOIN notes
                ON notes.subject_id = subjects.id
               AND notes.learning_group_id = learning_groups.id
               AND notes.is_archived = FALSE
             LEFT JOIN assignments
                ON assignments.subject_id = subjects.id
               AND assignments.teacher_id = :teacher_id
               AND assignments.learning_group_id = learning_groups.id
               AND assignments.status <> 'archived'
             LEFT JOIN exams
                ON exams.subject_id = subjects.id
               AND exams.teacher_id = :teacher_id
               AND exams.learning_group_id = learning_groups.id
               AND exams.status <> 'archived'
             WHERE teacher_class_subjects.teacher_id = :teacher_id
               AND teacher_class_subjects.status = 'active'
               AND learning_groups.status = 'active'
               AND subjects.is_active = TRUE
             GROUP BY teacher_class_subjects.id, subjects.id, learning_groups.id
             ORDER BY learning_groups.senior_level, learning_groups.stream, subjects.name",
            ['teacher_id' => $teacherId]
        );
    }

    public function classDetail(int $classId, int $teacherId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT teacher_class_subjects.id,
                    teacher_class_subjects.subject_id,
                    teacher_class_subjects.learning_group_id,
                    subjects.code,
                    subjects.name,
                    subjects.department,
                    learning_groups.display_name,
                    learning_groups.senior_level,
                    learning_groups.stream,
                    COUNT(DISTINCT chapters.id) AS chapter_count,
                    COUNT(DISTINCT topics.id) AS topic_count,
                    COUNT(DISTINCT notes.id) AS note_count,
                    COUNT(DISTINCT assignments.id) AS assignment_count,
                    COUNT(DISTINCT exams.id) AS exam_count,
                    COUNT(DISTINCT student_learning_groups.student_id) AS learner_count,
                    GREATEST(
                        COALESCE(MAX(notes.updated_at), TIMESTAMPTZ 'epoch'),
                        COALESCE(MAX(assignments.updated_at), TIMESTAMPTZ 'epoch'),
                        COALESCE(MAX(exams.updated_at), TIMESTAMPTZ 'epoch')
                    ) AS last_activity_at
             FROM teacher_class_subjects
             INNER JOIN subjects ON subjects.id = teacher_class_subjects.subject_id
             INNER JOIN learning_groups ON learning_groups.id = teacher_class_subjects.learning_group_id
             LEFT JOIN student_learning_groups
                ON student_learning_groups.learning_group_id = learning_groups.id
               AND student_learning_groups.status = 'active'
             LEFT JOIN chapters
                ON chapters.subject_id = subjects.id
               AND chapters.form_level = learning_groups.senior_level
             LEFT JOIN topics ON topics.chapter_id = chapters.id
             LEFT JOIN notes
                ON notes.subject_id = subjects.id
               AND notes.learning_group_id = learning_groups.id
               AND notes.is_archived = FALSE
             LEFT JOIN assignments
                ON assignments.subject_id = subjects.id
               AND assignments.teacher_id = :teacher_id
               AND assignments.learning_group_id = learning_groups.id
               AND assignments.status <> 'archived'
             LEFT JOIN exams
                ON exams.subject_id = subjects.id
               AND exams.teacher_id = :teacher_id
               AND exams.learning_group_id = learning_groups.id
               AND exams.status <> 'archived'
             WHERE teacher_class_subjects.id = :class_id
               AND teacher_class_subjects.teacher_id = :teacher_id
               AND teacher_class_subjects.status = 'active'
               AND learning_groups.status = 'active'
               AND subjects.is_active = TRUE
             GROUP BY teacher_class_subjects.id, subjects.id, learning_groups.id
             LIMIT 1"
        );
        $stmt->execute([
            'class_id' => $classId,
            'teacher_id' => $teacherId,
        ]);

        $class = $stmt->fetch();
        return is_array($class) ? $class : null;
    }

    public function learnerNotesForClass(int $subjectId, int $learningGroupId, int $teacherId): array
    {
        return $this->fetchAll(
            "SELECT notes.id, notes.title, notes.updated_at, notes.current_version,
                    users.full_name AS student_name,
                    users.school_login_id,
                    COALESCE(chapters.title, NULLIF(notes.content->>'chapter_title', '')) AS chapter_title,
                    COALESCE(topics.title, NULLIF(notes.content->>'topic_title', '')) AS topic_title,
                    COALESCE(reading_progress.completion_percent, 0) AS completion_percent,
                    COALESCE(reading_progress.time_spent_seconds, 0) AS time_spent_seconds,
                    reading_progress.last_position,
                    reading_progress.last_read_at,
                    reading_progress.updated_at AS progress_updated_at,
                    EXISTS (
                        SELECT 1
                        FROM note_versions created_versions
                        WHERE created_versions.note_id = notes.id
                          AND created_versions.version_number = 1
                          AND created_versions.created_by = :teacher_id
                    ) AS can_manage
             FROM notes
             INNER JOIN users ON users.id = notes.student_id
             LEFT JOIN chapters ON chapters.id = notes.chapter_id
             LEFT JOIN topics ON topics.id = notes.topic_id
             LEFT JOIN reading_progress
                ON reading_progress.note_id = notes.id
               AND reading_progress.student_id = notes.student_id
             WHERE notes.subject_id = :subject_id
               AND notes.learning_group_id = :learning_group_id
               AND notes.is_archived = FALSE
             ORDER BY COALESCE(reading_progress.updated_at, notes.updated_at) DESC, notes.updated_at DESC
             LIMIT 80",
            [
                'subject_id' => $subjectId,
                'learning_group_id' => $learningGroupId,
                'teacher_id' => $teacherId,
            ]
        );
    }

    public function assignmentsForSubject(int $subjectId, int $teacherId, ?int $learningGroupId = null): array
    {
        $groupFilter = $learningGroupId !== null ? 'AND assignments.learning_group_id = :learning_group_id' : '';
        $params = [
            'subject_id' => $subjectId,
            'teacher_id' => $teacherId,
        ];

        if ($learningGroupId !== null) {
            $params['learning_group_id'] = $learningGroupId;
        }

        return $this->fetchAll(
            "SELECT assignments.id, assignments.title, assignments.status, assignments.due_at,
                    COUNT(DISTINCT student_answers.student_id) FILTER (WHERE student_answers.status = 'submitted') AS submitted_count
             FROM assignments
             LEFT JOIN student_answers ON student_answers.assignment_id = assignments.id
             WHERE assignments.subject_id = :subject_id
               AND assignments.teacher_id = :teacher_id
               AND assignments.status <> 'archived'
               {$groupFilter}
             GROUP BY assignments.id
             ORDER BY assignments.created_at DESC
             LIMIT 10",
            $params
        );
    }

    public function examsForSubject(int $subjectId, int $teacherId, ?int $learningGroupId = null): array
    {
        $groupFilter = $learningGroupId !== null ? 'AND exams.learning_group_id = :learning_group_id' : '';
        $params = [
            'subject_id' => $subjectId,
            'teacher_id' => $teacherId,
        ];

        if ($learningGroupId !== null) {
            $params['learning_group_id'] = $learningGroupId;
        }

        return $this->fetchAll(
            "SELECT exams.id, exams.title, exams.status, exams.starts_at, exams.ends_at, exams.duration_minutes,
                    COUNT(DISTINCT exam_answers.student_id) FILTER (
                        WHERE exam_answers.status = 'submitted'
                           OR exam_answers.submitted_at IS NOT NULL
                           OR exam_answers.locked_at IS NOT NULL
                    ) AS submitted_count
             FROM exams
             LEFT JOIN exam_answers ON exam_answers.exam_id = exams.id
             WHERE exams.subject_id = :subject_id
               AND exams.teacher_id = :teacher_id
               AND exams.status <> 'archived'
               {$groupFilter}
             GROUP BY exams.id
             ORDER BY exams.created_at DESC
             LIMIT 10",
            $params
        );
    }

    private function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
