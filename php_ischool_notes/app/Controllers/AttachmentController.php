<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Repositories\AttachmentRepository;

final class AttachmentController extends Controller
{
    public function show(Request $request, string $id): void
    {
        $repo = new AttachmentRepository($this->app->db());
        $attachmentId = (int) $id;
        $attachment = $repo->find($attachmentId);
        $user = Session::get('user');
        $userId = is_array($user) ? (int) ($user['id'] ?? 0) : 0;
        $role = is_array($user) ? (string) ($user['role'] ?? '') : '';

        if ($attachment === null) {
            Response::html('Attachment not found.', 404);
            return;
        }

        if (! $repo->canView($attachmentId, $userId, $role)) {
            Response::html('You are not allowed to view this attachment.', 403);
            return;
        }

        $projectRoot = dirname(__DIR__, 2);
        $uploadRoot = realpath($projectRoot . '/storage/uploads');
        $path = realpath($projectRoot . '/' . ltrim((string) $attachment['storage_path'], '/'));

        if (! is_string($uploadRoot) || ! is_string($path) || ! str_starts_with($path, $uploadRoot)) {
            Response::html('Attachment not found.', 404);
            return;
        }

        $mimeType = (string) ($attachment['mime_type'] ?? 'application/octet-stream');
        $filename = str_replace(['"', "\r", "\n"], '', (string) $attachment['original_filename']);

        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
    }
}
