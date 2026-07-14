<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers\Student;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Repositories\AssignmentRepository;
use ISchoolNotes\Repositories\AttachmentRepository;
use ISchoolNotes\Services\UploadService;

final class AssignmentController extends Controller
{
    public function index(Request $request): void
    {
        $user = $this->user();
        $repo = new AssignmentRepository($this->app->db());

        $this->view('student/assignments/index', [
            'title' => 'Assignments',
            'user' => $user,
            'assignments' => $repo->publishedAssignmentsForStudent((int) $user['id']),
            'active_groups' => $repo->activeGroupsForStudent((int) $user['id']),
            'flash' => flash('status'),
        ]);
    }

    public function show(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new AssignmentRepository($this->app->db());
        $attachments = new AttachmentRepository($this->app->db());

        $assignment = $repo->findPublishedForStudent((int) $id, (int) $user['id']);
        if ($assignment === null) {
            Response::redirect('/student/assignments');
            return;
        }

        if ($repo->startsInFuture($assignment)) {
            $this->view('student/assignments/unavailable', [
                'title' => 'Assignment Not Open',
                'user' => $user,
                'assignment' => $assignment,
                'state' => 'scheduled',
            ]);
            return;
        }

        if ($repo->hasClosed($assignment) && ! $repo->isSubmitted((int) $assignment['id'], (int) $user['id'])) {
            $this->view('student/assignments/unavailable', [
                'title' => 'Assignment Closed',
                'user' => $user,
                'assignment' => $assignment,
                'state' => 'closed',
            ]);
            return;
        }

        $questions = [];
        foreach ($repo->questions((int) $assignment['id']) as $question) {
            $answer = $repo->ensureAnswer((int) $assignment['id'], (int) $question['id'], (int) $user['id']);
            $question['answer'] = $answer;
            $question['attachments'] = $attachments->forTarget('student_answer', (int) $answer['id']);
            $question['teacher_annotation'] = $repo->teacherAnnotationForAnswer((int) $answer['id']);
            $question['grade'] = $repo->gradeForAnswer((int) $answer['id']);
            $questions[] = $question;
        }

        $this->view('student/assignments/show', [
            'title' => 'Assignment Workspace',
            'user' => $user,
            'assignment' => $assignment,
            'questions' => $questions,
            'flash' => flash('status'),
            'error' => flash('error'),
        ]);
    }

    public function save(Request $request, string $id): void
    {
        $this->saveAnswers($request, (int) $id, false);
    }

    public function submit(Request $request, string $id): void
    {
        $this->saveAnswers($request, (int) $id, true);
    }

    private function saveAnswers(Request $request, int $assignmentId, bool $submit): void
    {
        $user = $this->user();
        $repo = new AssignmentRepository($this->app->db());
        $attachments = new AttachmentRepository($this->app->db());
        $uploadService = new UploadService($this->app->config('uploads'));

        $assignment = $repo->findPublishedForStudent($assignmentId, (int) $user['id']);
        if ($assignment === null) {
            Response::redirect('/student/assignments');
            return;
        }

        if ($repo->startsInFuture($assignment)) {
            Session::set('_flash.status', 'This assignment has not opened yet.');
            Response::redirect('/student/assignments/' . $assignmentId);
            return;
        }

        if ($repo->hasClosed($assignment) && ! $repo->isSubmitted($assignmentId, (int) $user['id'])) {
            Session::set('_flash.status', 'This assignment is closed.');
            Response::redirect('/student/assignments/' . $assignmentId);
            return;
        }

        $savedAnswerId = null;

        foreach ($repo->questions($assignmentId) as $question) {
            $questionId = (int) $question['id'];
            $answer = $repo->ensureAnswer($assignmentId, $questionId, (int) $user['id']);
            $savedAnswerId = (int) $answer['id'];

            $texts = $_POST['answer_text'] ?? [];
            $canvases = $_POST['annotation_json'] ?? [];
            $text = is_array($texts) ? (string) ($texts[$questionId] ?? '') : '';
            $canvasJson = is_array($canvases) ? (string) ($canvases[$questionId] ?? '{}') : '{}';
            $canvasState = json_decode($canvasJson, true);
            $canvasState = is_array($canvasState) ? $canvasState : [];

            $repo->saveAnswer((int) $answer['id'], (int) $user['id'], ['text' => $text], $canvasState);

            try {
                foreach ($uploadService->storeMany($request->file('attachments_' . $questionId)) as $stored) {
                    $attachments->create([
                        'target_type' => 'student_answer',
                        'target_id' => (int) $answer['id'],
                        'uploaded_by' => (int) $user['id'],
                        ...$stored,
                    ]);
                }
            } catch (\Throwable $throwable) {
                Session::set('_flash.error', $throwable->getMessage());
            }
        }

        if ($submit && $savedAnswerId !== null) {
            foreach ($repo->questions($assignmentId) as $question) {
                $answer = $repo->ensureAnswer($assignmentId, (int) $question['id'], (int) $user['id']);
                $repo->submitAnswer((int) $answer['id'], (int) $user['id']);
            }
            Session::set('_flash.status', 'Assignment submitted successfully. Your work is locked and waiting for teacher review.');
        } else {
            Session::set('_flash.status', 'Progress saved. You can still edit before submitting.');
        }

        Response::redirect('/student/assignments/' . $assignmentId);
    }

    private function user(): array
    {
        $user = Session::get('user');
        return is_array($user) ? $user : [];
    }
}
