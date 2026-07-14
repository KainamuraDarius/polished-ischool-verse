<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers\Teacher;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Repositories\AttachmentRepository;
use ISchoolNotes\Repositories\NoteRepository;
use ISchoolNotes\Repositories\TeacherWorkspaceRepository;
use ISchoolNotes\Services\UploadService;

final class NoteController extends Controller
{
    public function index(Request $request): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());

        $this->view('teacher/notes/index', [
            'title' => 'Created Notes',
            'user' => $user,
            'notes' => $repo->teacherCreatedNotes((int) $user['id']),
            'flash' => flash('status'),
            'error' => flash('error'),
        ]);
    }

    public function create(Request $request): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());
        $workspace = new TeacherWorkspaceRepository($this->app->db());

        $this->view('teacher/notes/create', [
            'title' => 'Create Class Note',
            'user' => $user,
            'classes' => $workspace->classes((int) $user['id']),
            'chapters' => $repo->allChapters(),
            'topics' => $repo->allTopics(),
            'selected_class_id' => (int) $request->input('class_id', 0),
            'error' => flash('error'),
            'flash' => flash('status'),
        ]);
    }

    public function store(Request $request): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());
        $workspace = new TeacherWorkspaceRepository($this->app->db());
        $classId = (int) $request->input('class_id', 0);

        if ($classId <= 0) {
            Session::set('_flash.error', 'Choose the class and stream that should receive this note.');
            Response::redirect('/teacher/notes/create');
            return;
        }

        $class = $workspace->classDetail($classId, (int) $user['id']);
        if ($class === null) {
            Session::set('_flash.error', 'Choose one of your assigned classes.');
            Response::redirect('/teacher/notes/create');
            return;
        }

        $students = $repo->studentsForLearningGroup((int) $class['learning_group_id']);
        if (empty($students)) {
            Session::set('_flash.error', $class['display_name'] . ' has no active learners yet. Choose a class stream with learners, or ask administration to assign learners to this stream.');
            Response::redirect('/teacher/notes/create?class_id=' . $classId);
            return;
        }

        try {
            $payload = $this->payloadFromRequest($request, $class);
            $noteIds = [];

            foreach ($students as $student) {
                $noteIds[] = $repo->create((int) $student['id'], $payload, (int) $user['id']);
            }

            try {
                $this->storeAttachments($request, $noteIds, (int) $user['id']);
            } catch (\Throwable $throwable) {
                Session::set('_flash.error', $throwable->getMessage());
            }

            Session::set(
                '_flash.status',
                'Note created for ' . $class['display_name'] . ' (' . count($noteIds) . ' learner' . (count($noteIds) === 1 ? '' : 's') . ').'
            );
            Response::redirect('/teacher/classes/' . $classId);
        } catch (\Throwable $throwable) {
            Session::set('_flash.error', $throwable->getMessage());
            Response::redirect('/teacher/notes/create?class_id=' . $classId);
        }
    }

    public function edit(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());
        $attachments = new AttachmentRepository($this->app->db());
        $note = $repo->findForTeacher((int) $id, (int) $user['id']);

        if ($note === null) {
            Response::redirect('/teacher/classes');
            return;
        }

        $this->view('teacher/notes/edit', [
            'title' => 'Edit Class Note',
            'user' => $user,
            'note' => $note,
            'chapters' => $repo->chaptersForSubject((int) $note['subject_id'], isset($note['senior_level']) ? (int) $note['senior_level'] : null),
            'topics' => $repo->topicsForSubject((int) $note['subject_id'], isset($note['senior_level']) ? (int) $note['senior_level'] : null),
            'versions' => $repo->versions((int) $note['id'], (int) $note['student_id']),
            'attachments' => $attachments->forTarget('note', (int) $note['id']),
            'flash' => flash('status'),
            'error' => flash('error'),
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());
        $note = $repo->findForTeacher((int) $id, (int) $user['id']);

        if ($note === null) {
            Response::redirect('/teacher/classes');
            return;
        }

        try {
            $repo->updateForTeacher((int) $id, (int) $user['id'], $this->payloadFromTeacherEdit($request, $note));

            try {
                $this->storeAttachments($request, [(int) $id], (int) $user['id']);
            } catch (\Throwable $throwable) {
                Session::set('_flash.error', $throwable->getMessage());
            }
        } catch (\Throwable $throwable) {
            Session::set('_flash.error', $throwable->getMessage());
            Response::redirect('/teacher/notes/' . (int) $id . '/edit');
            return;
        }

        Session::set('_flash.status', 'Class note updated for ' . $note['student_name'] . '.');
        Response::redirect('/teacher/notes/' . (int) $id . '/edit');
    }

    public function archive(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new NoteRepository($this->app->db());
        $note = $repo->findForTeacher((int) $id, (int) $user['id']);
        $classId = is_array($note) ? (int) ($note['class_assignment_id'] ?? 0) : 0;

        if ($repo->archiveForTeacher((int) $id, (int) $user['id'])) {
            Session::set('_flash.status', 'Class note archived for that learner.');
        }

        Response::redirect($classId > 0 ? '/teacher/classes/' . $classId : '/teacher/classes');
    }

    private function payloadFromRequest(Request $request, array $class): array
    {
        $title = trim((string) $request->input('title', ''));
        $subjectId = (int) $class['subject_id'];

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
            'learning_group_id' => (int) $class['learning_group_id'],
            'chapter_id' => null,
            'topic_id' => null,
            'title' => $title,
            'bookmarks' => [],
            'completion_percent' => 0,
            'content' => [
                'plain_text' => $body,
                'chapter_title' => $chapterTitle,
                'topic_title' => $topicTitle,
                'resource_links' => $resourceLinks,
                'summary' => substr($body, 0, 180),
                'teacher_created' => true,
                'teacher_id' => (int) $this->user()['id'],
                'class_stream' => $class['display_name'],
            ],
        ];
    }

    private function payloadFromTeacherEdit(Request $request, array $note): array
    {
        $title = trim((string) $request->input('title', ''));

        if ($title === '') {
            throw new \InvalidArgumentException('Give the note a title.');
        }

        $body = trim((string) $request->input('body', ''));
        $chapterTitle = trim((string) $request->input('chapter_title', ''));
        $topicTitle = trim((string) $request->input('topic_title', ''));
        $resourceLinks = $this->lines((string) $request->input('resource_links', ''));

        return [
            'subject_id' => (int) $note['subject_id'],
            'learning_group_id' => isset($note['learning_group_id']) ? (int) $note['learning_group_id'] : null,
            'chapter_id' => null,
            'topic_id' => null,
            'title' => $title,
            'bookmarks' => [],
            'completion_percent' => (int) ($note['completion_percent'] ?? 0),
            'content' => [
                'plain_text' => $body,
                'chapter_title' => $chapterTitle,
                'topic_title' => $topicTitle,
                'resource_links' => $resourceLinks,
                'summary' => substr($body, 0, 180),
                'teacher_created' => true,
                'teacher_id' => (int) $this->user()['id'],
                'class_stream' => (string) ($note['class_name'] ?? ''),
            ],
        ];
    }

    private function storeAttachments(Request $request, array $noteIds, int $userId): void
    {
        $uploadService = new UploadService($this->app->config('uploads'));
        $attachments = new AttachmentRepository($this->app->db());

        foreach ($uploadService->storeMany($request->file('attachments')) as $stored) {
            foreach ($noteIds as $noteId) {
                $attachments->create([
                    'target_type' => 'note',
                    'target_id' => (int) $noteId,
                    'uploaded_by' => $userId,
                    ...$stored,
                ]);
            }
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
