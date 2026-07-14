<?php

declare(strict_types=1);

namespace ISchoolNotes\Repositories;

use PDO;
use RuntimeException;

final class NoteRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function subjectCatalogue(int $studentId): array
    {
        return $this->fetchAll(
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
        );
    }

    public function subjectDetail(int $subjectId, int $studentId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT subjects.id, subjects.code, subjects.name, subjects.department,
                    MIN(learning_groups.senior_level) AS senior_level,
                    string_agg(DISTINCT learning_groups.display_name, ', ') AS class_streams,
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
             WHERE subjects.id = :subject_id
               AND subjects.is_active = TRUE
             GROUP BY subjects.id
             LIMIT 1"
        );
        $stmt->execute([
            'subject_id' => $subjectId,
            'student_id' => $studentId,
        ]);

        $subject = $stmt->fetch();
        return is_array($subject) ? $subject : null;
    }

    public function chaptersForSubject(int $subjectId, ?int $seniorLevel = null): array
    {
        $levelFilter = $seniorLevel !== null ? 'AND chapters.form_level = :senior_level' : '';
        $params = ['subject_id' => $subjectId];

        if ($seniorLevel !== null) {
            $params['senior_level'] = $seniorLevel;
        }

        return $this->fetchAll(
            "SELECT chapters.id, chapters.title, chapters.form_level, chapters.term,
                    COUNT(topics.id) AS topic_count
             FROM chapters
             LEFT JOIN topics ON topics.chapter_id = chapters.id
             WHERE chapters.subject_id = :subject_id
               {$levelFilter}
             GROUP BY chapters.id
             ORDER BY chapters.form_level, chapters.sort_order, chapters.title",
            $params
        );
    }

    public function topicsForSubject(int $subjectId, ?int $seniorLevel = null): array
    {
        $levelFilter = $seniorLevel !== null ? 'AND chapters.form_level = :senior_level' : '';
        $params = ['subject_id' => $subjectId];

        if ($seniorLevel !== null) {
            $params['senior_level'] = $seniorLevel;
        }

        return $this->fetchAll(
            "SELECT topics.id, topics.title, topics.objectives,
                    chapters.id AS chapter_id,
                    chapters.title AS chapter_title,
                    chapters.form_level
             FROM topics
             INNER JOIN chapters ON chapters.id = topics.chapter_id
             WHERE chapters.subject_id = :subject_id
               {$levelFilter}
             ORDER BY chapters.form_level, chapters.sort_order, topics.sort_order, topics.title",
            $params
        );
    }

    public function allChapters(): array
    {
        return $this->fetchAll(
            "SELECT chapters.id, chapters.subject_id, chapters.title, chapters.form_level, chapters.term,
                    subjects.name AS subject_name
             FROM chapters
             INNER JOIN subjects ON subjects.id = chapters.subject_id
             WHERE subjects.is_active = TRUE
             ORDER BY subjects.name, chapters.form_level, chapters.sort_order, chapters.title"
        );
    }

    public function allTopics(): array
    {
        return $this->fetchAll(
            "SELECT topics.id, topics.chapter_id, topics.title,
                    chapters.subject_id,
                    chapters.title AS chapter_title,
                    chapters.form_level,
                    subjects.name AS subject_name
             FROM topics
             INNER JOIN chapters ON chapters.id = topics.chapter_id
             INNER JOIN subjects ON subjects.id = chapters.subject_id
             WHERE subjects.is_active = TRUE
             ORDER BY subjects.name, chapters.form_level, chapters.sort_order, topics.sort_order, topics.title"
        );
    }

    public function notesForStudent(int $studentId, ?int $subjectId = null, int $limit = 50): array
    {
        $params = [
            'student_id' => $studentId,
            'limit' => $limit,
        ];
        $subjectFilter = '';

        if ($subjectId !== null) {
            $subjectFilter = 'AND notes.subject_id = :subject_id';
            $params['subject_id'] = $subjectId;
        }

        return $this->fetchAll(
            "SELECT notes.id, notes.title, notes.content, notes.current_version, notes.last_saved_at,
                    notes.updated_at, subjects.name AS subject_name, subjects.code AS subject_code,
                    COALESCE(chapters.title, NULLIF(notes.content->>'chapter_title', '')) AS chapter_title,
                    chapters.form_level,
                    COALESCE(topics.title, NULLIF(notes.content->>'topic_title', '')) AS topic_title,
                    COALESCE(reading_progress.completion_percent, 0) AS completion_percent,
                    COALESCE(reading_progress.time_spent_seconds, 0) AS time_spent_seconds,
                    reading_progress.last_position,
                    reading_progress.last_read_at,
                    EXISTS (
                        SELECT 1
                        FROM note_versions created_versions
                        WHERE created_versions.note_id = notes.id
                          AND created_versions.version_number = 1
                          AND created_versions.created_by <> notes.student_id
                    ) AS is_teacher_note
             FROM notes
             INNER JOIN subjects ON subjects.id = notes.subject_id
             LEFT JOIN chapters ON chapters.id = notes.chapter_id
             LEFT JOIN topics ON topics.id = notes.topic_id
             LEFT JOIN reading_progress
                ON reading_progress.note_id = notes.id
               AND reading_progress.student_id = notes.student_id
             WHERE notes.student_id = :student_id
               AND notes.is_archived = FALSE
               {$subjectFilter}
             ORDER BY notes.updated_at DESC
             LIMIT :limit",
            $params
        );
    }

    public function findForStudent(int $noteId, int $studentId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT notes.*, subjects.name AS subject_name, subjects.code AS subject_code,
                    COALESCE(chapters.title, NULLIF(notes.content->>'chapter_title', '')) AS chapter_title,
                    chapters.form_level,
                    COALESCE(topics.title, NULLIF(notes.content->>'topic_title', '')) AS topic_title,
                    COALESCE(reading_progress.completion_percent, 0) AS completion_percent,
                    COALESCE(reading_progress.time_spent_seconds, 0) AS time_spent_seconds,
                    reading_progress.last_position,
                    reading_progress.last_read_at,
                    EXISTS (
                        SELECT 1
                        FROM note_versions created_versions
                        WHERE created_versions.note_id = notes.id
                          AND created_versions.version_number = 1
                          AND created_versions.created_by <> notes.student_id
                    ) AS is_teacher_note
             FROM notes
             INNER JOIN subjects ON subjects.id = notes.subject_id
             LEFT JOIN chapters ON chapters.id = notes.chapter_id
             LEFT JOIN topics ON topics.id = notes.topic_id
             LEFT JOIN reading_progress
                ON reading_progress.note_id = notes.id
               AND reading_progress.student_id = notes.student_id
             WHERE notes.id = :note_id
               AND notes.student_id = :student_id
               AND notes.is_archived = FALSE
             LIMIT 1"
        );
        $stmt->execute([
            'note_id' => $noteId,
            'student_id' => $studentId,
        ]);

        $note = $stmt->fetch();
        return is_array($note) ? $note : null;
    }

    public function findForTeacher(int $noteId, int $teacherId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT notes.*, subjects.name AS subject_name, subjects.code AS subject_code,
                    COALESCE(chapters.title, NULLIF(notes.content->>'chapter_title', '')) AS chapter_title,
                    chapters.form_level,
                    COALESCE(topics.title, NULLIF(notes.content->>'topic_title', '')) AS topic_title,
                    users.full_name AS student_name,
                    users.school_login_id,
                    learning_groups.display_name AS class_name,
                    learning_groups.senior_level,
                    teacher_class_subjects.id AS class_assignment_id,
                    COALESCE(reading_progress.completion_percent, 0) AS completion_percent,
                    COALESCE(reading_progress.time_spent_seconds, 0) AS time_spent_seconds,
                    reading_progress.last_position,
                    reading_progress.last_read_at,
                    TRUE AS is_teacher_note
             FROM notes
             INNER JOIN subjects ON subjects.id = notes.subject_id
             INNER JOIN users ON users.id = notes.student_id
             INNER JOIN teacher_class_subjects
                ON teacher_class_subjects.teacher_id = :teacher_id
               AND teacher_class_subjects.subject_id = notes.subject_id
               AND teacher_class_subjects.learning_group_id = notes.learning_group_id
               AND teacher_class_subjects.status = 'active'
             LEFT JOIN learning_groups ON learning_groups.id = notes.learning_group_id
             LEFT JOIN chapters ON chapters.id = notes.chapter_id
             LEFT JOIN topics ON topics.id = notes.topic_id
             LEFT JOIN reading_progress
                ON reading_progress.note_id = notes.id
               AND reading_progress.student_id = notes.student_id
             WHERE notes.id = :note_id
               AND notes.is_archived = FALSE
               AND EXISTS (
                    SELECT 1
                    FROM note_versions created_versions
                    WHERE created_versions.note_id = notes.id
                      AND created_versions.version_number = 1
                      AND created_versions.created_by = :teacher_id
               )
             LIMIT 1"
        );
        $stmt->execute([
            'note_id' => $noteId,
            'teacher_id' => $teacherId,
        ]);

        $note = $stmt->fetch();
        return is_array($note) ? $note : null;
    }

    public function teacherCreatedNotes(int $teacherId, int $limit = 80): array
    {
        return $this->fetchAll(
            "SELECT notes.id, notes.title, notes.updated_at, notes.current_version,
                    subjects.name AS subject_name,
                    subjects.code AS subject_code,
                    users.full_name AS student_name,
                    users.school_login_id,
                    learning_groups.display_name AS class_name,
                    learning_groups.senior_level,
                    learning_groups.stream,
                    COALESCE(chapters.title, NULLIF(notes.content->>'chapter_title', '')) AS chapter_title,
                    COALESCE(topics.title, NULLIF(notes.content->>'topic_title', '')) AS topic_title,
                    COALESCE(reading_progress.completion_percent, 0) AS completion_percent,
                    COALESCE(reading_progress.time_spent_seconds, 0) AS time_spent_seconds,
                    reading_progress.last_position,
                    reading_progress.last_read_at,
                    reading_progress.updated_at AS progress_updated_at
             FROM notes
             INNER JOIN subjects ON subjects.id = notes.subject_id
             INNER JOIN users ON users.id = notes.student_id
             INNER JOIN learning_groups ON learning_groups.id = notes.learning_group_id
             INNER JOIN teacher_class_subjects
                ON teacher_class_subjects.teacher_id = :teacher_id
               AND teacher_class_subjects.subject_id = notes.subject_id
               AND teacher_class_subjects.learning_group_id = notes.learning_group_id
               AND teacher_class_subjects.status = 'active'
             INNER JOIN note_versions created_versions
                ON created_versions.note_id = notes.id
               AND created_versions.version_number = 1
               AND created_versions.created_by = :teacher_id
             LEFT JOIN chapters ON chapters.id = notes.chapter_id
             LEFT JOIN topics ON topics.id = notes.topic_id
             LEFT JOIN reading_progress
                ON reading_progress.note_id = notes.id
               AND reading_progress.student_id = notes.student_id
             WHERE notes.is_archived = FALSE
             ORDER BY COALESCE(reading_progress.updated_at, notes.updated_at) DESC, notes.updated_at DESC
             LIMIT :limit",
            [
                'teacher_id' => $teacherId,
                'limit' => $limit,
            ]
        );
    }

    public function versions(int $noteId, int $studentId): array
    {
        return $this->fetchAll(
            "SELECT note_versions.id, note_versions.version_number, note_versions.reason,
                    note_versions.created_at
             FROM note_versions
             INNER JOIN notes ON notes.id = note_versions.note_id
             WHERE note_versions.note_id = :note_id
               AND notes.student_id = :student_id
             ORDER BY note_versions.version_number DESC
             LIMIT 12",
            [
                'note_id' => $noteId,
                'student_id' => $studentId,
            ]
        );
    }

    public function activeStudents(): array
    {
        return $this->fetchAll(
            "SELECT users.id, users.school_login_id, users.full_name, users.email
             FROM users
             INNER JOIN roles ON roles.id = users.role_id
             WHERE roles.name = 'student'
               AND users.status = 'active'
             ORDER BY users.full_name"
        );
    }

    public function studentsForLearningGroup(int $learningGroupId): array
    {
        return $this->fetchAll(
            "SELECT users.id, users.school_login_id, users.full_name, users.email
             FROM users
             INNER JOIN roles ON roles.id = users.role_id
             INNER JOIN student_learning_groups ON student_learning_groups.student_id = users.id
             WHERE roles.name = 'student'
               AND users.status = 'active'
               AND student_learning_groups.status = 'active'
               AND student_learning_groups.learning_group_id = :learning_group_id
             ORDER BY users.full_name",
            ['learning_group_id' => $learningGroupId]
        );
    }

    public function create(int $studentId, array $data, ?int $createdBy = null): int
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO notes
                    (student_id, learning_group_id, subject_id, chapter_id, topic_id, title, content, bookmarks,
                     current_version, last_saved_at)
                 VALUES
                    (:student_id, :learning_group_id, :subject_id, :chapter_id, :topic_id, :title, :content, :bookmarks,
                     1, NOW())
                 RETURNING id"
            );
            $stmt->execute([
                'student_id' => $studentId,
                ...$this->noteParams($data),
            ]);

            $noteId = (int) $stmt->fetchColumn();
            $this->insertVersion($noteId, $createdBy ?? $studentId, 1, $data['content'], 'created');
            $this->saveProgress($noteId, $studentId, $data);

            $this->db->commit();
            return $noteId;
        } catch (\Throwable $throwable) {
            $this->db->rollBack();
            throw $throwable;
        }
    }

    public function update(int $noteId, int $studentId, array $data, string $reason = 'manual'): void
    {
        $this->db->beginTransaction();

        try {
            $current = $this->findForStudent($noteId, $studentId);
            if ($current === null) {
                throw new RuntimeException('Note not found.');
            }

            $nextVersion = (int) $current['current_version'] + 1;

            $stmt = $this->db->prepare(
                "UPDATE notes
                 SET subject_id = :subject_id,
                     learning_group_id = COALESCE(:learning_group_id, learning_group_id),
                     chapter_id = :chapter_id,
                     topic_id = :topic_id,
                     title = :title,
                     content = :content,
                     bookmarks = :bookmarks,
                     current_version = :current_version,
                     last_saved_at = NOW(),
                     updated_at = NOW()
                 WHERE id = :note_id
                   AND student_id = :student_id"
            );
            $stmt->execute([
                'note_id' => $noteId,
                'student_id' => $studentId,
                'current_version' => $nextVersion,
                ...$this->noteParams($data),
            ]);

            $this->insertVersion($noteId, $studentId, $nextVersion, $data['content'], $reason);
            $this->saveProgress($noteId, $studentId, $data);

            $this->db->commit();
        } catch (\Throwable $throwable) {
            $this->db->rollBack();
            throw $throwable;
        }
    }

    public function updateForTeacher(int $noteId, int $teacherId, array $data, string $reason = 'teacher_edit'): void
    {
        $this->db->beginTransaction();

        try {
            $current = $this->findForTeacher($noteId, $teacherId);
            if ($current === null) {
                throw new RuntimeException('Note not found.');
            }

            $nextVersion = (int) $current['current_version'] + 1;

            $stmt = $this->db->prepare(
                "UPDATE notes
                 SET subject_id = :subject_id,
                     learning_group_id = COALESCE(:learning_group_id, learning_group_id),
                     chapter_id = :chapter_id,
                     topic_id = :topic_id,
                     title = :title,
                     content = :content,
                     bookmarks = :bookmarks,
                     current_version = :current_version,
                     last_saved_at = NOW(),
                     updated_at = NOW()
                 WHERE id = :note_id
                   AND is_archived = FALSE"
            );
            $stmt->execute([
                'note_id' => $noteId,
                'current_version' => $nextVersion,
                ...$this->noteParams($data),
            ]);

            $this->insertVersion($noteId, $teacherId, $nextVersion, $data['content'], $reason);

            $this->db->commit();
        } catch (\Throwable $throwable) {
            $this->db->rollBack();
            throw $throwable;
        }
    }

    public function archiveForTeacher(int $noteId, int $teacherId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE notes
             SET is_archived = TRUE,
                 updated_at = NOW()
             WHERE notes.id = :note_id
               AND notes.is_archived = FALSE
               AND EXISTS (
                    SELECT 1
                    FROM note_versions created_versions
                    WHERE created_versions.note_id = notes.id
                      AND created_versions.version_number = 1
                      AND created_versions.created_by = :teacher_id
               )
               AND EXISTS (
                    SELECT 1
                    FROM teacher_class_subjects
                    WHERE teacher_class_subjects.teacher_id = :teacher_id
                      AND teacher_class_subjects.subject_id = notes.subject_id
                      AND teacher_class_subjects.learning_group_id = notes.learning_group_id
                      AND teacher_class_subjects.status = 'active'
               )"
        );
        $stmt->execute([
            'note_id' => $noteId,
            'teacher_id' => $teacherId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function saveReadingProgress(int $noteId, int $studentId, array $payload): ?array
    {
        $note = $this->findForStudent($noteId, $studentId);

        if ($note === null || empty($note['is_teacher_note'])) {
            return null;
        }

        $totalPages = max(1, min(300, (int) ($payload['total_pages'] ?? 1)));
        $currentPage = max(1, min($totalPages, (int) ($payload['current_page'] ?? 1)));
        $submittedFurthest = max(1, min($totalPages, (int) ($payload['furthest_page'] ?? $currentPage)));
        $existingPosition = $this->decodePosition($note['last_position'] ?? null);
        $existingTotal = max(0, (int) ($existingPosition['total_pages'] ?? 0));
        $existingFurthest = max(0, (int) ($existingPosition['furthest_page'] ?? 0));
        $furthestPage = max($currentPage, $submittedFurthest);

        if ($existingTotal === $totalPages) {
            $furthestPage = max($furthestPage, min($totalPages, $existingFurthest));
        }

        $completion = (int) ceil(($furthestPage / $totalPages) * 100);
        if ($existingTotal === $totalPages) {
            $completion = max($completion, (int) ($note['completion_percent'] ?? 0));
        }
        $completion = max(0, min(100, $completion));
        $timeDelta = max(0, min(300, (int) ($payload['time_spent_seconds'] ?? 0)));
        $lastPosition = [
            'source' => 'teacher_note_reader',
            'current_page' => $currentPage,
            'furthest_page' => $furthestPage,
            'total_pages' => $totalPages,
            'algorithm' => 'furthest_page_v1',
        ];

        $updated = $this->db->prepare(
            "UPDATE reading_progress
             SET subject_id = :subject_id,
                 chapter_id = :chapter_id,
                 topic_id = :topic_id,
                 completion_percent = :completion_percent,
                 last_position = :last_position,
                 time_spent_seconds = LEAST(2147483647, time_spent_seconds + :time_spent_seconds),
                 last_read_at = NOW(),
                 updated_at = NOW()
             WHERE student_id = :student_id
               AND note_id = :note_id"
        );
        $updated->execute([
            'student_id' => $studentId,
            'note_id' => $noteId,
            'subject_id' => (int) $note['subject_id'],
            'chapter_id' => $note['chapter_id'] ?? null,
            'topic_id' => $note['topic_id'] ?? null,
            'completion_percent' => $completion,
            'last_position' => json_encode($lastPosition, JSON_THROW_ON_ERROR),
            'time_spent_seconds' => $timeDelta,
        ]);

        if ($updated->rowCount() === 0) {
            $insert = $this->db->prepare(
                "INSERT INTO reading_progress
                    (student_id, subject_id, chapter_id, topic_id, note_id, completion_percent,
                     last_position, time_spent_seconds, last_read_at)
                 VALUES
                    (:student_id, :subject_id, :chapter_id, :topic_id, :note_id, :completion_percent,
                     :last_position, :time_spent_seconds, NOW())"
            );
            $insert->execute([
                'student_id' => $studentId,
                'note_id' => $noteId,
                'subject_id' => (int) $note['subject_id'],
                'chapter_id' => $note['chapter_id'] ?? null,
                'topic_id' => $note['topic_id'] ?? null,
                'completion_percent' => $completion,
                'last_position' => json_encode($lastPosition, JSON_THROW_ON_ERROR),
                'time_spent_seconds' => $timeDelta,
            ]);
        }

        $stmt = $this->db->prepare(
            "SELECT completion_percent, time_spent_seconds, last_position, last_read_at
             FROM reading_progress
             WHERE student_id = :student_id
               AND note_id = :note_id
             LIMIT 1"
        );
        $stmt->execute([
            'student_id' => $studentId,
            'note_id' => $noteId,
        ]);

        $progress = $stmt->fetch();
        return is_array($progress) ? $progress : null;
    }

    private function noteParams(array $data): array
    {
        return [
            'learning_group_id' => $data['learning_group_id'] ?? null,
            'subject_id' => $data['subject_id'],
            'chapter_id' => $data['chapter_id'],
            'topic_id' => $data['topic_id'],
            'title' => $data['title'],
            'content' => json_encode($data['content'], JSON_THROW_ON_ERROR),
            'bookmarks' => json_encode($data['bookmarks'], JSON_THROW_ON_ERROR),
        ];
    }

    private function insertVersion(int $noteId, int $studentId, int $version, array $content, string $reason): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO note_versions (note_id, created_by, version_number, content, reason)
             VALUES (:note_id, :student_id, :version_number, :content, :reason)"
        );
        $stmt->execute([
            'note_id' => $noteId,
            'student_id' => $studentId,
            'version_number' => $version,
            'content' => json_encode($content, JSON_THROW_ON_ERROR),
            'reason' => $reason,
        ]);
    }

    private function saveProgress(int $noteId, int $studentId, array $data): void
    {
        if (! $this->isTeacherCreatedNote($noteId, $studentId)) {
            return;
        }

        $completion = max(0, min(100, (int) $data['completion_percent']));

        $updated = $this->db->prepare(
            "UPDATE reading_progress
             SET subject_id = :subject_id,
                 chapter_id = :chapter_id,
                 topic_id = :topic_id,
                 completion_percent = GREATEST(completion_percent, :completion_percent),
                 updated_at = NOW()
             WHERE student_id = :student_id
               AND note_id = :note_id"
        );
        $updated->execute([
            'student_id' => $studentId,
            'note_id' => $noteId,
            'subject_id' => $data['subject_id'],
            'chapter_id' => $data['chapter_id'],
            'topic_id' => $data['topic_id'],
            'completion_percent' => $completion,
        ]);

        if ($updated->rowCount() > 0) {
            return;
        }

        $insert = $this->db->prepare(
            "INSERT INTO reading_progress
                (student_id, subject_id, chapter_id, topic_id, note_id, completion_percent,
                 last_position, last_read_at)
             VALUES
                (:student_id, :subject_id, :chapter_id, :topic_id, :note_id, :completion_percent,
                 :last_position, NOW())"
        );
        $insert->execute([
            'student_id' => $studentId,
            'note_id' => $noteId,
            'subject_id' => $data['subject_id'],
            'chapter_id' => $data['chapter_id'],
            'topic_id' => $data['topic_id'],
            'completion_percent' => $completion,
            'last_position' => json_encode(['source' => 'note_editor'], JSON_THROW_ON_ERROR),
        ]);
    }

    private function isTeacherCreatedNote(int $noteId, int $studentId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT EXISTS (
                SELECT 1
                FROM notes
                INNER JOIN note_versions
                   ON note_versions.note_id = notes.id
                  AND note_versions.version_number = 1
                WHERE notes.id = :note_id
                  AND notes.student_id = :student_id
                  AND note_versions.created_by <> notes.student_id
            )"
        );
        $stmt->execute([
            'note_id' => $noteId,
            'student_id' => $studentId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    private function decodePosition(mixed $position): array
    {
        if (! is_string($position) || trim($position) === '') {
            return [];
        }

        $decoded = json_decode($position, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            if ($value === null) {
                $type = PDO::PARAM_NULL;
            }
            $stmt->bindValue(':' . $key, $value, $type);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
