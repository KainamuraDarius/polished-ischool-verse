<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers\Teacher;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Repositories\AssignmentRepository;
use ISchoolNotes\Repositories\AttachmentRepository;
use ISchoolNotes\Repositories\TeacherWorkspaceRepository;
use ISchoolNotes\Support\SchoolTime;

final class AssignmentController extends Controller
{
    public function index(Request $request): void
    {
        $user = $this->user();
        $repo = new AssignmentRepository($this->app->db());

        $this->view('teacher/assignments/index', [
            'title' => 'Assignments',
            'user' => $user,
            'assignments' => $repo->teacherAssignments((int) $user['id']),
            'flash' => flash('status'),
        ]);
    }

    public function create(Request $request): void
    {
        $user = $this->user();
        $workspace = new TeacherWorkspaceRepository($this->app->db());

        $this->view('teacher/assignments/create', [
            'title' => 'Create Assignment',
            'user' => $user,
            'classes' => $workspace->classes((int) $user['id']),
            'selected_class_id' => (int) $request->input('class_id', 0),
            'error' => flash('error'),
        ]);
    }

    public function store(Request $request): void
    {
        $user = $this->user();
        $repo = new AssignmentRepository($this->app->db());
        $workspace = new TeacherWorkspaceRepository($this->app->db());

        $title = trim((string) $request->input('title'));
        $classId = (int) $request->input('class_id', 0);
        $class = $classId > 0 ? $workspace->classDetail($classId, (int) $user['id']) : null;
        try {
            $questions = $this->questionsFromRequest(false);
            $availableFrom = SchoolTime::fromRequest($request, 'available_from', false);
            $dueAt = SchoolTime::fromRequest($request, 'due_at', false);
            $this->assertTimingOrder($availableFrom, $dueAt);
        } catch (\InvalidArgumentException $exception) {
            Session::set('_flash.error', $exception->getMessage());
            Response::redirect('/teacher/assignments/create' . ($classId > 0 ? '?class_id=' . $classId : ''));
            return;
        }

        if ($title === '' || empty($questions) || $class === null) {
            Session::set('_flash.error', 'Choose one of your classes, add a title, and add at least one question.');
            Response::redirect('/teacher/assignments/create' . ($classId > 0 ? '?class_id=' . $classId : ''));
            return;
        }

        $totalScore = array_sum(array_map(static fn (array $question): float => (float) $question['max_score'], $questions));
        $status = $this->statusFromRequest($request);

        try {
            $assignmentId = $repo->createAssignment((int) $user['id'], [
                'subject_id' => (int) $class['subject_id'],
                'learning_group_id' => (int) $class['learning_group_id'],
                'title' => $title,
                'instructions' => trim((string) $request->input('instructions')),
                'questions' => $questions,
                'available_from' => $availableFrom,
                'due_at' => $dueAt,
                'status' => $status,
                'total_score' => $totalScore,
            ]);
        } catch (\Throwable $throwable) {
            Session::set('_flash.error', 'The assignment was not created. ' . $this->friendlyFailureDetail($throwable));
            Response::redirect('/teacher/assignments/create' . ($classId > 0 ? '?class_id=' . $classId : ''));
            return;
        }

        Session::set('_flash.status', $this->createdAssignmentMessage($title, (string) $class['display_name'], $status, $availableFrom, $dueAt));
        Response::redirect('/teacher/assignments/' . $assignmentId . '/submissions');
    }

    public function edit(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new AssignmentRepository($this->app->db());
        $assignment = $repo->findForTeacher((int) $id, (int) $user['id']);

        if ($assignment === null) {
            Response::redirect('/teacher/assignments');
            return;
        }

        $this->view('teacher/assignments/edit', [
            'title' => 'Edit Assignment',
            'user' => $user,
            'assignment' => $assignment,
            'questions' => $repo->questions((int) $assignment['id']),
            'flash' => flash('status'),
            'error' => flash('error'),
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new AssignmentRepository($this->app->db());
        $assignment = $repo->findForTeacher((int) $id, (int) $user['id']);

        if ($assignment === null) {
            Response::redirect('/teacher/assignments');
            return;
        }

        $title = trim((string) $request->input('title'));
        try {
            $questions = $this->questionsFromRequest(true);
            $availableFrom = SchoolTime::fromRequest($request, 'available_from', false);
            $dueAt = SchoolTime::fromRequest($request, 'due_at', false);
            $this->assertTimingOrder($availableFrom, $dueAt);
        } catch (\InvalidArgumentException $exception) {
            Session::set('_flash.error', $exception->getMessage());
            Response::redirect('/teacher/assignments/' . (int) $id . '/edit');
            return;
        }

        if ($title === '' || empty($questions)) {
            Session::set('_flash.error', 'Keep the assignment title and every existing question filled in.');
            Response::redirect('/teacher/assignments/' . (int) $id . '/edit');
            return;
        }

        $totalScore = array_sum(array_map(static fn (array $question): float => (float) $question['max_score'], $questions));

        try {
            $repo->updateAssignment((int) $id, (int) $user['id'], [
                'subject_id' => (int) $assignment['subject_id'],
                'learning_group_id' => isset($assignment['learning_group_id']) ? (int) $assignment['learning_group_id'] : null,
                'title' => $title,
                'instructions' => trim((string) $request->input('instructions')),
                'questions' => $questions,
                'available_from' => $availableFrom,
                'due_at' => $dueAt,
                'status' => $this->statusFromRequest($request, true),
                'total_score' => $totalScore,
            ]);
        } catch (\Throwable $throwable) {
            Session::set('_flash.error', $throwable->getMessage());
            Response::redirect('/teacher/assignments/' . (int) $id . '/edit');
            return;
        }

        Session::set('_flash.status', 'Assignment updated.');
        Response::redirect('/teacher/assignments/' . (int) $id . '/edit');
    }

    public function archive(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new AssignmentRepository($this->app->db());

        if ($repo->archiveAssignment((int) $id, (int) $user['id'])) {
            Session::set('_flash.status', 'Assignment archived. Learners will no longer see it.');
        }

        Response::redirect('/teacher/assignments');
    }

    public function submissions(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new AssignmentRepository($this->app->db());
        $assignment = $repo->findForTeacher((int) $id, (int) $user['id']);

        if ($assignment === null) {
            Response::redirect('/teacher/assignments');
            return;
        }

        $this->view('teacher/assignments/submissions', [
            'title' => 'Assignment Submissions',
            'user' => $user,
            'assignment' => $assignment,
            'answers' => $repo->submittedAnswersForTeacher((int) $user['id'], (int) $id),
            'flash' => flash('status'),
        ]);
    }

    public function mark(Request $request, string $answerId): void
    {
        $user = $this->user();
        $repo = new AssignmentRepository($this->app->db());
        $answer = $repo->findAnswerForTeacher((int) $answerId, (int) $user['id']);

        if ($answer === null) {
            Response::redirect('/teacher/assignments');
            return;
        }

        $attachments = new AttachmentRepository($this->app->db());

        $this->view('teacher/assignments/mark', [
            'title' => 'Mark Learner Work',
            'user' => $user,
            'answer' => $answer,
            'attachments' => $attachments->forTarget('student_answer', (int) $answer['id']),
            'submission_attachments' => $attachments->forAssignmentSubmission((int) $answer['assignment_id'], (int) $answer['student_id']),
            'teacher_annotation' => $repo->teacherAnnotationForAnswer((int) $answer['id']),
            'grade' => $repo->gradeForAnswer((int) $answer['id']),
            'flash' => flash('status'),
        ]);
    }

    public function saveMark(Request $request, string $answerId): void
    {
        $user = $this->user();
        $repo = new AssignmentRepository($this->app->db());
        $answer = $repo->findAnswerForTeacher((int) $answerId, (int) $user['id']);

        if ($answer === null) {
            Response::redirect('/teacher/assignments');
            return;
        }

        $annotationJson = (string) $request->input('teacher_annotation_json', '{}');
        $annotation = json_decode($annotationJson, true);
        $annotation = is_array($annotation) ? $annotation : [];
        $maxScore = max(1, (float) $answer['max_score']);
        $score = min($maxScore, max(0, (float) $request->input('score', 0)));

        $repo->saveTeacherMark(
            (int) $answer['id'],
            (int) $user['id'],
            (int) $answer['student_id'],
            $annotation,
            trim((string) $request->input('comment')),
            $score,
            $maxScore
        );

        Session::set('_flash.status', 'Marking saved and released to the learner.');
        Response::redirect('/teacher/answers/' . $answerId . '/mark');
    }

    private function user(): array
    {
        $user = Session::get('user');
        return is_array($user) ? $user : [];
    }

    private function questionsFromRequest(bool $requireIds): array
    {
        $ids = $_POST['question_id'] ?? [];
        $prompts = $_POST['question_prompt'] ?? [];
        $scores = $_POST['question_max_score'] ?? [];
        $ids = is_array($ids) ? $ids : [$ids];
        $prompts = is_array($prompts) ? $prompts : [$prompts];
        $scores = is_array($scores) ? $scores : [$scores];
        $questions = [];

        foreach ($prompts as $index => $prompt) {
            $prompt = trim((string) $prompt);
            $id = (int) ($ids[$index] ?? 0);

            if ($prompt === '') {
                continue;
            }

            $questions[] = [
                'id' => $id,
                'prompt' => $prompt,
                'max_score' => max(1, (float) ($scores[$index] ?? 10)),
            ];
        }

        return $questions;
    }

    private function assertTimingOrder(?string $availableFrom, ?string $dueAt): void
    {
        if ($availableFrom === null || $dueAt === null) {
            return;
        }

        if ((int) strtotime($dueAt) <= (int) strtotime($availableFrom)) {
            throw new \InvalidArgumentException('Set the due time after the opening time.');
        }
    }

    private function statusFromRequest(Request $request, bool $allowArchived = false): string
    {
        $status = (string) $request->input('status', 'published');
        $allowed = $allowArchived ? ['published', 'draft', 'archived'] : ['published', 'draft'];

        return in_array($status, $allowed, true) ? $status : 'draft';
    }

    private function createdAssignmentMessage(string $title, string $className, string $status, ?string $availableFrom, ?string $dueAt): string
    {
        $visibility = $status === 'published' ? 'published for learners' : 'saved as draft';
        $opens = $availableFrom !== null ? ' Opens ' . \short_datetime($availableFrom) . '.' : ' It is open immediately.';
        $due = $dueAt !== null ? ' Due ' . \short_datetime($dueAt) . '.' : '';

        return 'Assignment "' . $title . '" was created successfully and ' . $visibility . ' in ' . $className . '.' . $opens . $due;
    }

    private function friendlyFailureDetail(\Throwable $throwable): string
    {
        if (filter_var(\env_value('APP_DEBUG', false), FILTER_VALIDATE_BOOL)) {
            return $throwable->getMessage();
        }

        return 'Please check the form and try again.';
    }
}
