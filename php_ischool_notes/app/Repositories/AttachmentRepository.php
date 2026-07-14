<?php

declare(strict_types=1);

namespace ISchoolNotes\Repositories;

use PDO;

final class AttachmentRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO attachments
                (target_type, target_id, uploaded_by, storage_path, original_filename, mime_type, size_bytes, metadata)
             VALUES
                (:target_type, :target_id, :uploaded_by, :storage_path, :original_filename, :mime_type, :size_bytes, :metadata)
             RETURNING id"
        );
        $stmt->execute([
            'target_type' => $data['target_type'],
            'target_id' => $data['target_id'],
            'uploaded_by' => $data['uploaded_by'],
            'storage_path' => $data['storage_path'],
            'original_filename' => $data['original_filename'],
            'mime_type' => $data['mime_type'],
            'size_bytes' => $data['size_bytes'],
            'metadata' => json_encode($data['metadata'] ?? [], JSON_THROW_ON_ERROR),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function forTarget(string $targetType, int $targetId): array
    {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM attachments
             WHERE target_type = :target_type AND target_id = :target_id
             ORDER BY created_at ASC"
        );
        $stmt->execute([
            'target_type' => $targetType,
            'target_id' => $targetId,
        ]);

        return $stmt->fetchAll();
    }

    public function forAssignmentSubmission(int $assignmentId, int $studentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT attachments.*,
                    student_answers.id AS answer_id,
                    assignment_questions.sort_order AS question_sort_order,
                    assignment_questions.prompt AS question_prompt
             FROM attachments
             INNER JOIN student_answers
                ON attachments.target_type = 'student_answer'
               AND student_answers.id = attachments.target_id
             INNER JOIN assignment_questions
                ON assignment_questions.id = student_answers.question_id
             WHERE student_answers.assignment_id = :assignment_id
               AND student_answers.student_id = :student_id
             ORDER BY assignment_questions.sort_order ASC, attachments.created_at ASC"
        );
        $stmt->execute([
            'assignment_id' => $assignmentId,
            'student_id' => $studentId,
        ]);

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM attachments WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $attachment = $stmt->fetch();

        return is_array($attachment) ? $attachment : null;
    }

    public function canView(int $attachmentId, int $userId, string $role): bool
    {
        if (in_array($role, ['teacher', 'admin'], true)) {
            $stmt = $this->db->prepare(
                "SELECT 1
                 FROM attachments
                 LEFT JOIN student_answers
                    ON attachments.target_type = 'student_answer'
                   AND student_answers.id = attachments.target_id
                 LEFT JOIN assignments ON assignments.id = student_answers.assignment_id
                 LEFT JOIN exam_answers
                    ON attachments.target_type = 'exam_answer'
                   AND exam_answers.id = attachments.target_id
                 LEFT JOIN exams ON exams.id = exam_answers.exam_id
                 WHERE attachments.id = :attachment_id
                   AND (
                        assignments.teacher_id = :user_id
                        OR exams.teacher_id = :user_id
                        OR attachments.uploaded_by = :user_id
                   )
                 LIMIT 1"
            );
            $stmt->execute([
                'attachment_id' => $attachmentId,
                'user_id' => $userId,
            ]);

            if ($stmt->fetchColumn()) {
                return true;
            }
        }

        $stmt = $this->db->prepare(
            "SELECT 1
             FROM attachments
             LEFT JOIN student_answers
                ON attachments.target_type = 'student_answer'
               AND student_answers.id = attachments.target_id
             LEFT JOIN exam_answers
                ON attachments.target_type = 'exam_answer'
               AND exam_answers.id = attachments.target_id
             LEFT JOIN notes
                ON attachments.target_type = 'note'
               AND notes.id = attachments.target_id
             WHERE attachments.id = :attachment_id
               AND (
                    attachments.uploaded_by = :user_id
                    OR student_answers.student_id = :user_id
                    OR exam_answers.student_id = :user_id
                    OR notes.student_id = :user_id
               )
             LIMIT 1"
        );
        $stmt->execute([
            'attachment_id' => $attachmentId,
            'user_id' => $userId,
        ]);

        return (bool) $stmt->fetchColumn();
    }
}
