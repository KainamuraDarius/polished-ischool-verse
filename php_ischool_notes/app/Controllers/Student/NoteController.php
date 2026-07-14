<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers\Student;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Repositories\AttachmentRepository;
use ISchoolNotes\Repositories\NoteRepository;
use ISchoolNotes\Services\UploadService;

final class NoteController extends Controller
{
    public function subjects(Request $request): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());

        $this->view('student/subjects/index', [
            'title' => 'My Subjects',
            'user' => $user,
            'subjects' => $repo->subjectCatalogue((int) $user['id']),
        ]);
    }

    public function subject(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());
        $subject = $repo->subjectDetail((int) $id, (int) $user['id']);

        if ($subject === null) {
            Response::redirect('/student/subjects');
            return;
        }

        $this->view('student/subjects/show', [
            'title' => $subject['name'],
            'user' => $user,
            'subject' => $subject,
            'chapters' => $repo->chaptersForSubject((int) $subject['id'], isset($subject['senior_level']) ? (int) $subject['senior_level'] : null),
            'topics' => $repo->topicsForSubject((int) $subject['id'], isset($subject['senior_level']) ? (int) $subject['senior_level'] : null),
            'notes' => $repo->notesForStudent((int) $user['id'], (int) $subject['id']),
        ]);
    }

    public function index(Request $request): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());

        $this->view('student/notes/index', [
            'title' => 'My Notes',
            'user' => $user,
            'notes' => $repo->notesForStudent((int) $user['id']),
            'flash' => flash('status'),
        ]);
    }

    public function create(Request $request): void
    {
        $user = $this->user();

        $this->viewForm($user, [
            'title' => 'Create Note',
            'note' => null,
            'versions' => [],
            'attachments' => [],
            'action' => '/student/notes',
            'method_label' => 'Create Note',
        ]);
    }

    public function store(Request $request): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());

        try {
            $data = $this->payloadFromRequest($request);
            $noteId = $repo->create((int) $user['id'], $data);

            try {
                $this->storeAttachments($request, $noteId, (int) $user['id']);
                Session::set('_flash.status', 'Note created.');
            } catch (\Throwable $throwable) {
                Session::set('_flash.error', $throwable->getMessage());
            }

            Response::redirect('/student/notes/' . $noteId);
        } catch (\Throwable $throwable) {
            Session::set('_flash.error', $throwable->getMessage());
            Response::redirect('/student/notes/create');
        }
    }

    public function show(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());
        $attachments = new AttachmentRepository($this->app->db());
        $note = $repo->findForStudent((int) $id, (int) $user['id']);

        if ($note === null) {
            Response::redirect('/student/notes');
            return;
        }

        $this->viewForm($user, [
            'title' => 'Edit Note',
            'note' => $note,
            'versions' => $repo->versions((int) $note['id'], (int) $user['id']),
            'attachments' => $attachments->forTarget('note', (int) $note['id']),
            'action' => '/student/notes/' . $note['id'],
            'method_label' => 'Save Note',
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $this->saveExisting($request, (int) $id, false);
    }

    public function autosave(Request $request, string $id): void
    {
        $this->saveExisting($request, (int) $id, true);
    }

    public function progress(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());
        $progress = $repo->saveReadingProgress((int) $id, (int) $user['id'], $request->json());

        if ($progress === null) {
            Response::json([
                'ok' => false,
                'message' => 'Reading progress is tracked only for teacher notes.',
            ], 403);
            return;
        }

        Response::json([
            'ok' => true,
            'completion_percent' => (int) ($progress['completion_percent'] ?? 0),
            'time_spent_seconds' => (int) ($progress['time_spent_seconds'] ?? 0),
            'last_position' => decode_json($progress['last_position'] ?? null),
            'last_read_at' => $progress['last_read_at'] ?? null,
        ]);
    }

    private function saveExisting(Request $request, int $noteId, bool $json): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());

        if ($repo->findForStudent($noteId, (int) $user['id']) === null) {
            $json ? Response::json(['ok' => false, 'message' => 'Note not found.'], 404) : Response::redirect('/student/notes');
            return;
        }

        try {
            $repo->update($noteId, (int) $user['id'], $this->payloadFromRequest($request), $json ? 'autosave' : 'manual');

            if (! $json) {
                try {
                    $this->storeAttachments($request, $noteId, (int) $user['id']);
                } catch (\Throwable $throwable) {
                    Session::set('_flash.error', $throwable->getMessage());
                }
            }
        } catch (\Throwable $throwable) {
            if ($json) {
                Response::json(['ok' => false, 'message' => $throwable->getMessage()], 422);
                return;
            }

            Session::set('_flash.error', $throwable->getMessage());
            Response::redirect('/student/notes/' . $noteId);
            return;
        }

        if ($json) {
            Response::json([
                'ok' => true,
                'message' => 'Autosaved',
                'saved_at' => date('H:i:s'),
            ]);
            return;
        }

        Session::set('_flash.status', 'Note saved.');
        Response::redirect('/student/notes/' . $noteId);
    }

    private function viewForm(array $user, array $data): void
    {
        $repo = new NoteRepository($this->app->db());

        $this->view('student/notes/form', [
            'user' => $user,
            'subjects' => $repo->subjectCatalogue((int) $user['id']),
            'flash' => flash('status'),
            'error' => flash('error'),
            ...$data,
        ]);
    }

    private function payloadFromRequest(Request $request): array
    {
        $title = trim((string) $request->input('title', ''));
        $subjectId = (int) $request->input('subject_id', 0);

        if ($title === '') {
            throw new \InvalidArgumentException('Give the note a title.');
        }

        if ($subjectId <= 0) {
            throw new \InvalidArgumentException('Choose a subject for the note.');
        }

        $body = trim((string) $request->input('body', ''));
        $chapterTitle = trim((string) $request->input('chapter_title', ''));
        $topicTitle = trim((string) $request->input('topic_title', ''));
        $resourceLinks = $this->lines((string) $request->input('resource_links', ''));

        return [
            'subject_id' => $subjectId,
            'chapter_id' => null,
            'topic_id' => null,
            'title' => $title,
            'bookmarks' => [],
            'completion_percent' => (int) $request->input('completion_percent', 0),
            'content' => [
                'plain_text' => $body,
                'chapter_title' => $chapterTitle,
                'topic_title' => $topicTitle,
                'resource_links' => $resourceLinks,
                'summary' => substr($body, 0, 180),
            ],
        ];
    }

    private function storeAttachments(Request $request, int $noteId, int $userId): void
    {
        $uploadService = new UploadService($this->app->config('uploads'));
        $attachments = new AttachmentRepository($this->app->db());

        foreach ($uploadService->storeMany($request->file('attachments')) as $stored) {
            $attachments->create([
                'target_type' => 'note',
                'target_id' => $noteId,
                'uploaded_by' => $userId,
                ...$stored,
            ]);
        }
    }

    private function nullableInt(mixed $value): ?int
    {
        $int = (int) $value;
        return $int > 0 ? $int : null;
    }

    private function lines(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $value) ?: [])));
    }

    private function user(): array
    {
        $user = Session::get('user');
        return is_array($user) ? $user : [];
    }
}
