<?php

declare(strict_types=1);

namespace ISchoolNotes\Repositories;

use PDO;

final class DashboardRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function studentDashboard(int $studentId): array
    {
        return [
            'active_groups' => $this->fetchAll(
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
            ),
            'subjects' => $this->fetchAll(
                "SELECT subjects.id, subjects.code, subjects.name, subjects.department,
                        COUNT(DISTINCT chapters.id) AS chapter_count,
                        COUNT(DISTINCT topics.id) AS topic_count,
                        COUNT(DISTINCT notes.id) AS note_count
                 FROM subjects
                 INNER JOIN teacher_class_subjects
                    ON teacher_class_subjects.subject_id = subjects.id
                   AND teacher_class_subjects.status = 'active'
                 INNER JOIN learning_groups
                    ON learning_groups.id = teacher_class_subjects.learning_group_id
                   AND learning_groups.status = 'active'
                 INNER JOIN student_learning_groups
                    ON student_learning_groups.learning_group_id = learning_groups.id
                   AND student_learning_groups.student_id = :student_id
                   AND student_learning_groups.status = 'active'
                 LEFT JOIN chapters
                    ON chapters.subject_id = subjects.id
                   AND chapters.form_level = learning_groups.senior_level
                 LEFT JOIN topics ON topics.chapter_id = chapters.id
                 LEFT JOIN notes
                    ON notes.subject_id = subjects.id
                   AND notes.student_id = :student_id
                   AND notes.is_archived = FALSE
                 WHERE subjects.is_active = TRUE
                 GROUP BY subjects.id
                 ORDER BY subjects.name",
                ['student_id' => $studentId]
            ),
            'notes' => $this->fetchAll(
                "SELECT notes.id, notes.title, notes.last_saved_at, subjects.name AS subject_name,
                        COALESCE(topics.title, NULLIF(notes.content->>'topic_title', '')) AS topic_title,
                        COALESCE(reading_progress.completion_percent, 0) AS completion_percent,
                        EXISTS (
                            SELECT 1
                            FROM note_versions created_versions
                            WHERE created_versions.note_id = notes.id
                              AND created_versions.version_number = 1
                              AND created_versions.created_by <> notes.student_id
                        ) AS is_teacher_note
                 FROM notes
                 INNER JOIN subjects ON subjects.id = notes.subject_id
                 LEFT JOIN topics ON topics.id = notes.topic_id
                 LEFT JOIN reading_progress
                    ON reading_progress.note_id = notes.id
                   AND reading_progress.student_id = notes.student_id
                 WHERE notes.student_id = :student_id
                   AND notes.is_archived = FALSE
                 ORDER BY notes.updated_at DESC
                 LIMIT 6",
                ['student_id' => $studentId]
            ),
            'assignments' => $this->fetchAll(
                "SELECT assignments.id, assignments.title, assignments.available_from, assignments.due_at,
                        assignments.allow_late_submissions,
                        subjects.name AS subject_name,
                        learning_groups.display_name AS class_name,
                        CASE
                            WHEN EXISTS (
                                SELECT 1
                                FROM student_answers
                                WHERE student_answers.assignment_id = assignments.id
                                  AND student_answers.student_id = :student_id
                                  AND student_answers.status = 'submitted'
                            ) THEN 'submitted'
                            ELSE 'to_do'
                        END AS answer_status,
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
                 ORDER BY assignments.available_from NULLS FIRST, assignments.due_at NULLS LAST, assignments.created_at DESC
                 LIMIT 6",
                ['student_id' => $studentId]
            ),
            'exams' => $this->fetchAll(
                "SELECT *
                 FROM (
                    SELECT exams.id, exams.title, exams.duration_minutes, exams.starts_at, exams.ends_at, exams.created_at,
                            subjects.name AS subject_name,
                            CASE
                                WHEN EXISTS (
                                    SELECT 1
                                    FROM exam_answers
                                    WHERE exam_answers.exam_id = exams.id
                                      AND exam_answers.student_id = :student_id
                                      AND (
                                          exam_answers.status = 'submitted'
                                          OR exam_answers.submitted_at IS NOT NULL
                                          OR exam_answers.locked_at IS NOT NULL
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
            ),
            'pending_assignments_count' => (int) $this->fetchValue(
                "SELECT COUNT(*)
                 FROM assignments
                 WHERE assignments.status = 'published'
                   AND (assignments.available_from IS NULL OR assignments.available_from <= NOW())
                   AND (
                        assignments.due_at IS NULL
                        OR assignments.due_at > NOW()
                        OR assignments.allow_late_submissions = TRUE
                   )
                   AND (
                        assignments.learning_group_id IS NULL
                        OR assignments.learning_group_id IN (
                            SELECT learning_group_id
                            FROM student_learning_groups
                            WHERE student_id = :student_id
                              AND status = 'active'
                        )
                   )
                   AND NOT EXISTS (
                        SELECT 1
                        FROM student_answers
                        WHERE student_answers.assignment_id = assignments.id
                          AND student_answers.student_id = :student_id
                          AND student_answers.status = 'submitted'
                   )",
                ['student_id' => $studentId]
            ),
            'pending_exams_count' => (int) $this->fetchValue(
                "SELECT COUNT(*)
                 FROM exams
                 WHERE exams.status = 'published'
                   AND (exams.ends_at IS NULL OR exams.ends_at > NOW())
                   AND (
                        exams.learning_group_id IS NULL
                        OR exams.learning_group_id IN (
                            SELECT learning_group_id
                            FROM student_learning_groups
                            WHERE student_id = :student_id
                              AND status = 'active'
                        )
                   )
                   AND NOT EXISTS (
                        SELECT 1
                        FROM exam_answers
                        WHERE exam_answers.exam_id = exams.id
                          AND exam_answers.student_id = :student_id
                          AND (
                              exam_answers.status = 'submitted'
                              OR exam_answers.submitted_at IS NOT NULL
                              OR exam_answers.locked_at IS NOT NULL
                          )
                   )",
                ['student_id' => $studentId]
            ),
        ];
    }

    public function teacherDashboard(int $teacherId): array
    {
        return [
            'subjects' => $this->fetchAll(
                "SELECT teacher_class_subjects.id,
                        subjects.code,
                        learning_groups.display_name AS name,
                        subjects.name AS subject_name,
                        subjects.department,
                        learning_groups.senior_level,
                        learning_groups.stream,
                        COUNT(DISTINCT student_learning_groups.student_id) AS learner_count,
                        COUNT(DISTINCT notes.id) AS note_count,
                        COUNT(DISTINCT assignments.id) AS assignment_count,
                        COUNT(DISTINCT exams.id) AS exam_count
                 FROM teacher_class_subjects
                 INNER JOIN subjects ON subjects.id = teacher_class_subjects.subject_id
                 INNER JOIN learning_groups ON learning_groups.id = teacher_class_subjects.learning_group_id
                 LEFT JOIN student_learning_groups
                    ON student_learning_groups.learning_group_id = learning_groups.id
                   AND student_learning_groups.status = 'active'
                 LEFT JOIN notes
                    ON notes.subject_id = subjects.id
                   AND notes.learning_group_id = learning_groups.id
                   AND notes.is_archived = FALSE
                 LEFT JOIN assignments
                    ON assignments.subject_id = subjects.id
                   AND assignments.learning_group_id = learning_groups.id
                   AND assignments.teacher_id = :teacher_id
                   AND assignments.status <> 'archived'
                 LEFT JOIN exams
                    ON exams.subject_id = subjects.id
                   AND exams.learning_group_id = learning_groups.id
                   AND exams.teacher_id = :teacher_id
                   AND exams.status <> 'archived'
                 WHERE teacher_class_subjects.teacher_id = :teacher_id
                   AND teacher_class_subjects.status = 'active'
                   AND learning_groups.status = 'active'
                   AND subjects.is_active = TRUE
                 GROUP BY teacher_class_subjects.id, subjects.id, learning_groups.id
                 ORDER BY learning_groups.senior_level, learning_groups.stream, subjects.name",
                ['teacher_id' => $teacherId]
            ),
            'assignments' => $this->fetchAll(
                "SELECT assignments.id, assignments.title, assignments.status, assignments.due_at,
                        subjects.name AS subject_name,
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
                   AND assignments.status <> 'archived'
                 GROUP BY assignments.id, subjects.name, learning_groups.display_name
                 ORDER BY assignments.created_at DESC
                 LIMIT 6",
                ['teacher_id' => $teacherId]
            ),
            'exams' => $this->fetchAll(
                "SELECT exams.id, exams.title, exams.status, exams.duration_minutes,
                        subjects.name AS subject_name,
                        learning_groups.display_name AS class_name,
                        exams.starts_at,
                        exams.ends_at,
                        COUNT(DISTINCT exam_answers.student_id) FILTER (
                            WHERE exam_answers.status = 'submitted'
                               OR exam_answers.submitted_at IS NOT NULL
                               OR exam_answers.locked_at IS NOT NULL
                        ) AS submitted_count
                 FROM exams
                 INNER JOIN subjects ON subjects.id = exams.subject_id
                 LEFT JOIN learning_groups ON learning_groups.id = exams.learning_group_id
                 LEFT JOIN exam_answers ON exam_answers.exam_id = exams.id
                 WHERE exams.teacher_id = :teacher_id
                   AND exams.status <> 'archived'
                 GROUP BY exams.id, subjects.name, learning_groups.display_name
                 ORDER BY exams.created_at DESC
                 LIMIT 5",
                ['teacher_id' => $teacherId]
            ),
            'marking_queue' => $this->fetchAll(
                "SELECT *
                 FROM (
                    SELECT student_answers.id,
                            assignments.title AS assignment_title,
                            users.full_name AS student_name,
                            student_answers.submitted_at
                     FROM student_answers
                     INNER JOIN assignments ON assignments.id = student_answers.assignment_id
                     INNER JOIN users ON users.id = student_answers.student_id
                     LEFT JOIN grades
                        ON grades.target_type = 'student_answer'
                       AND grades.target_id = student_answers.id
                       AND grades.student_id = student_answers.student_id
                     WHERE assignments.teacher_id = :teacher_id
                       AND student_answers.status = 'submitted'
                       AND grades.id IS NULL
                    UNION ALL
                    SELECT MIN(exam_answers.id) AS id,
                            exams.title || ' exam attempt' AS assignment_title,
                            users.full_name AS student_name,
                            COALESCE(MAX(exam_answers.submitted_at), MAX(exam_answers.locked_at), MAX(exam_answers.updated_at)) AS submitted_at
                     FROM exam_answers
                     INNER JOIN exams ON exams.id = exam_answers.exam_id
                     INNER JOIN users ON users.id = exam_answers.student_id
                     LEFT JOIN grades
                        ON grades.target_type = 'exam_answer'
                       AND grades.target_id = exam_answers.id
                       AND grades.student_id = exam_answers.student_id
                     WHERE exams.teacher_id = :teacher_id
                       AND (
                            exam_answers.status = 'submitted'
                            OR exam_answers.submitted_at IS NOT NULL
                            OR exam_answers.locked_at IS NOT NULL
                       )
                       AND grades.id IS NULL
                     GROUP BY exams.id, exams.title, users.id, users.full_name
                 ) AS marking
                 ORDER BY submitted_at ASC NULLS LAST
                 LIMIT 8",
                ['teacher_id' => $teacherId]
            ),
        ];
    }

    private function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function fetchValue(string $sql, array $params = []): mixed
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
}
