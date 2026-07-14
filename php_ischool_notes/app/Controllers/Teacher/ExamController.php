<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers\Teacher;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Repositories\AttachmentRepository;
use ISchoolNotes\Repositories\ExamRepository;
use ISchoolNotes\Repositories\TeacherWorkspaceRepository;
use ISchoolNotes\Support\SchoolTime;

final class ExamController extends Controller
{
    public function index(Request $request): void
    {
        $user = $this->user();
        $repo = new ExamRepository($this->app->db());
        $repo->submitExpiredAttemptsForTeacher((int) $user['id']);

        $this->view('teacher/exams/index', [
            'title' => 'Exams',
            'user' => $user,
            'exams' => $repo->teacherExams((int) $user['id']),
            'flash' => flash('status'),
        ]);
    }

    public function create(Request $request): void
    {
        $user = $this->user();
        $workspace = new TeacherWorkspaceRepository($this->app->db());

        $this->view('teacher/exams/create', [
            'title' => 'Create Exam',
            'user' => $user,
            'classes' => $workspace->classes((int) $user['id']),
            'selected_class_id' => (int) $request->input('class_id', 0),
            'error' => flash('error'),
        ]);
    }

    public function store(Request $request): void
    {
        $user = $this->user();
        $repo = new ExamRepository($this->app->db());
        $workspace = new TeacherWorkspaceRepository($this->app->db());
        $title = trim((string) $request->input('title'));
        $classId = (int) $request->input('class_id', 0);
        $class = $classId > 0 ? $workspace->classDetail($classId, (int) $user['id']) : null;
        $duration = max(1, (int) $request->input('duration_minutes', 30));
        $status = $this->statusFromRequest($request);
        try {
            $questions = $this->questionsFromRequest();
            $timing = $this->timingFromRequest($request, $duration, $status);
        } catch (\InvalidArgumentException $exception) {
            Session::set('_flash.error', $exception->getMessage());
            Response::redirect('/teacher/exams/create' . ($classId > 0 ? '?class_id=' . $classId : ''));
            return;
        }

        if ($title === '' || $class === null || empty($questions)) {
            Session::set('_flash.error', 'Choose one of your classes, add a title, start time, duration, and at least one question.');
            Response::redirect('/teacher/exams/create' . ($classId > 0 ? '?class_id=' . $classId : ''));
            return;
        }

        $totalScore = array_sum(array_map(static fn (array $question): float => (float) $question['max_score'], $questions));

        try {
            $examId = $repo->createExam((int) $user['id'], [
                'subject_id' => (int) $class['subject_id'],
                'learning_group_id' => (int) $class['learning_group_id'],
                'title' => $title,
                'instructions' => trim((string) $request->input('instructions')),
                'starts_at' => $timing['starts_at'],
                'ends_at' => $timing['ends_at'],
                'duration_minutes' => $duration,
                'status' => $status,
                'fullscreen_required' => $request->input('fullscreen_required') === '1',
                'questions' => $questions,
                'total_score' => $totalScore,
            ]);
        } catch (\Throwable $throwable) {
            Session::set('_flash.error', 'The exam was not created. ' . $this->friendlyFailureDetail($throwable));
            Response::redirect('/teacher/exams/create' . ($classId > 0 ? '?class_id=' . $classId : ''));
            return;
        }

        Session::set('_flash.status', $this->createdExamMessage($title, (string) $class['display_name'], (int) ($class['learner_count'] ?? 0), $status, $timing['starts_at'], $timing['ends_at'], $duration));
        Response::redirect('/teacher/exams');
    }

    public function edit(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new ExamRepository($this->app->db());
        $repo->submitExpiredAttemptsForTeacher((int) $user['id']);
        $exam = $repo->findForTeacher((int) $id, (int) $user['id']);

        if ($exam === null) {
            Response::redirect('/teacher/exams');
            return;
        }

        $this->view('teacher/exams/edit', [
            'title' => 'Edit Exam',
            'user' => $user,
            'exam' => $exam,
            'questions' => $repo->questions((int) $exam['id']),
            'flash' => flash('status'),
            'error' => flash('error'),
        ]);
    }

    public function attempts(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new ExamRepository($this->app->db());
        $exam = $repo->findForTeacher((int) $id, (int) $user['id']);

        if ($exam === null) {
            Response::redirect('/teacher/exams');
            return;
        }

        $this->view('teacher/exams/attempts', [
            'title' => 'Exam Attempts',
            'user' => $user,
            'exam' => $exam,
            'attempts' => $repo->submittedAttemptsForTeacher((int) $user['id'], (int) $exam['id']),
            'flash' => flash('status'),
        ]);
    }

    public function markAttempt(Request $request, string $id, string $studentId): void
    {
        $user = $this->user();
        $repo = new ExamRepository($this->app->db());
        $exam = $repo->findForTeacher((int) $id, (int) $user['id']);

        if ($exam === null) {
            Response::redirect('/teacher/exams');
            return;
        }

        $answers = $repo->answersForTeacherAttempt((int) $user['id'], (int) $id, (int) $studentId);
        if (empty($answers)) {
            Response::redirect('/teacher/exams/' . (int) $id . '/attempts');
            return;
        }

        $attachmentRepo = new AttachmentRepository($this->app->db());
        foreach ($answers as &$answer) {
            $answer['teacher_annotation'] = $repo->teacherAnnotationForAnswer((int) $answer['id']);
            $answer['grade'] = $repo->gradeForAnswer((int) $answer['id']);
            $answer['attachments'] = $attachmentRepo->forTarget('exam_answer', (int) $answer['id']);
        }
        unset($answer);

        $this->view('teacher/exams/mark', [
            'title' => 'Mark Exam Attempt',
            'user' => $user,
            'exam' => $exam,
            'answers' => $answers,
            'student' => [
                'id' => (int) $studentId,
                'name' => (string) $answers[0]['student_name'],
                'login_id' => (string) $answers[0]['school_login_id'],
            ],
            'flash' => flash('status'),
        ]);
    }

    public function saveAttemptMark(Request $request, string $id, string $studentId): void
    {
        $user = $this->user();
        $repo = new ExamRepository($this->app->db());
        $answers = $repo->answersForTeacherAttempt((int) $user['id'], (int) $id, (int) $studentId);

        if (empty($answers)) {
            Response::redirect('/teacher/exams/' . (int) $id . '/attempts');
            return;
        }

        $annotations = $_POST['teacher_annotation_json'] ?? [];
        $scores = $_POST['score'] ?? [];
        $comments = $_POST['comment'] ?? [];
        $annotations = is_array($annotations) ? $annotations : [];
        $scores = is_array($scores) ? $scores : [];
        $comments = is_array($comments) ? $comments : [];

        foreach ($answers as $answer) {
            $answerId = (int) $answer['id'];
            $annotationJson = (string) ($annotations[$answerId] ?? '{}');
            $annotation = json_decode($annotationJson, true);
            $annotation = is_array($annotation) ? $annotation : [];
            $maxScore = max(1, (float) $answer['max_score']);
            $score = min($maxScore, max(0, (float) ($scores[$answerId] ?? 0)));

            $repo->saveTeacherMark(
                $answerId,
                (int) $user['id'],
                (int) $answer['student_id'],
                $annotation,
                trim((string) ($comments[$answerId] ?? '')),
                $score,
                $maxScore
            );
        }

        Session::set('_flash.status', 'Exam marking saved and released to the learner.');
        Response::redirect('/teacher/exams/' . (int) $id . '/attempts/' . (int) $studentId . '/mark');
    }

    public function update(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new ExamRepository($this->app->db());
        $exam = $repo->findForTeacher((int) $id, (int) $user['id']);

        if ($exam === null) {
            Response::redirect('/teacher/exams');
            return;
        }

        $title = trim((string) $request->input('title'));
        $duration = max(1, (int) $request->input('duration_minutes', 30));
        $status = $this->statusFromRequest($request, true);
        try {
            $questions = $this->questionsFromRequest();
            $timing = $this->timingFromRequest($request, $duration, $status);
        } catch (\InvalidArgumentException $exception) {
            Session::set('_flash.error', $exception->getMessage());
            Response::redirect('/teacher/exams/' . (int) $id . '/edit');
            return;
        }

        if ($title === '' || empty($questions)) {
            Session::set('_flash.error', 'Keep the exam title and every existing question filled in.');
            Response::redirect('/teacher/exams/' . (int) $id . '/edit');
            return;
        }

        $totalScore = array_sum(array_map(static fn (array $question): float => (float) $question['max_score'], $questions));

        try {
            $repo->updateExam((int) $id, (int) $user['id'], [
                'subject_id' => (int) $exam['subject_id'],
                'learning_group_id' => isset($exam['learning_group_id']) ? (int) $exam['learning_group_id'] : null,
                'title' => $title,
                'instructions' => trim((string) $request->input('instructions')),
                'starts_at' => $timing['starts_at'],
                'ends_at' => $timing['ends_at'],
                'duration_minutes' => $duration,
                'status' => $status,
                'fullscreen_required' => $request->input('fullscreen_required') === '1',
                'questions' => $questions,
                'total_score' => $totalScore,
            ]);
        } catch (\Throwable $throwable) {
            Session::set('_flash.error', $throwable->getMessage());
            Response::redirect('/teacher/exams/' . (int) $id . '/edit');
            return;
        }

        Session::set('_flash.status', 'Exam updated.');
        Response::redirect('/teacher/exams/' . (int) $id . '/edit');
    }

    public function archive(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new ExamRepository($this->app->db());

        if ($repo->archiveExam((int) $id, (int) $user['id'])) {
            Session::set('_flash.status', 'Exam archived. Learners will no longer see it.');
        }

        Response::redirect('/teacher/exams');
    }

    private function user(): array
    {
        $user = Session::get('user');
        return is_array($user) ? $user : [];
    }

    private function questionsFromRequest(): array
    {
        $questions = [];
        $objectiveIds = $this->arrayInput('objective_id');
        $objectivePrompts = $this->arrayInput('objective_prompt');
        $objectiveScores = $this->arrayInput('objective_max_score');
        $objectiveCorrect = $this->arrayInput('objective_correct');
        $objectiveOptions = [
            'A' => $this->arrayInput('objective_option_a'),
            'B' => $this->arrayInput('objective_option_b'),
            'C' => $this->arrayInput('objective_option_c'),
            'D' => $this->arrayInput('objective_option_d'),
        ];

        foreach ($objectivePrompts as $index => $prompt) {
            $prompt = trim((string) $prompt);

            if ($prompt === '') {
                continue;
            }

            $options = [];
            foreach ($objectiveOptions as $label => $values) {
                $value = trim((string) ($values[$index] ?? ''));
                if ($value !== '') {
                    $options[$label] = $value;
                }
            }

            $correct = strtoupper(trim((string) ($objectiveCorrect[$index] ?? '')));

            if (count($options) < 2) {
                throw new \InvalidArgumentException('Each Section A objective question needs at least two answer choices.');
            }

            if (! isset($options[$correct])) {
                throw new \InvalidArgumentException('Choose the correct answer for every Section A objective question.');
            }

            $questions[] = [
                'id' => (int) ($objectiveIds[$index] ?? 0),
                'prompt' => $prompt,
                'max_score' => max(1, (float) ($objectiveScores[$index] ?? 1)),
                'settings' => [
                    'section' => 'section_a',
                    'section_label' => 'Section A',
                    'question_type' => 'objective',
                    'answer_modes' => ['choice'],
                    'options' => $options,
                    'correct_option' => $correct,
                ],
            ];
        }

        $structuredIds = $this->arrayInput('structured_id');
        $structuredPrompts = $this->arrayInput('structured_prompt');
        $structuredScores = $this->arrayInput('structured_max_score');

        foreach ($structuredPrompts as $index => $prompt) {
            $prompt = trim((string) $prompt);

            if ($prompt === '') {
                continue;
            }

            $questions[] = [
                'id' => (int) ($structuredIds[$index] ?? 0),
                'prompt' => $prompt,
                'max_score' => max(1, (float) ($structuredScores[$index] ?? 10)),
                'settings' => [
                    'section' => 'section_b',
                    'section_label' => 'Section B',
                    'question_type' => 'structured',
                    'answer_modes' => ['text', 'annotation'],
                ],
            ];
        }

        if (! empty($questions)) {
            return $questions;
        }

        $legacyPrompts = $this->arrayInput('question_prompt');
        $legacyScores = $this->arrayInput('question_max_score');

        foreach ($legacyPrompts as $index => $prompt) {
            $prompt = trim((string) $prompt);

            if ($prompt !== '') {
                $questions[] = [
                    'id' => 0,
                    'prompt' => $prompt,
                    'max_score' => max(1, (float) ($legacyScores[$index] ?? 10)),
                    'settings' => [
                        'section' => 'section_b',
                        'section_label' => 'Section B',
                        'question_type' => 'structured',
                        'answer_modes' => ['text', 'annotation'],
                    ],
                ];
            }
        }

        return $questions;
    }

    private function arrayInput(string $key): array
    {
        $value = $_POST[$key] ?? [];
        return is_array($value) ? $value : [$value];
    }

    private function statusFromRequest(Request $request, bool $allowArchived = false): string
    {
        $status = (string) $request->input('status', 'published');
        $allowed = $allowArchived ? ['published', 'draft', 'archived'] : ['published', 'draft'];

        return in_array($status, $allowed, true) ? $status : 'draft';
    }

    private function timingFromRequest(Request $request, int $durationMinutes, string $status): array
    {
        $startsAt = SchoolTime::fromRequest($request, 'starts_at', $status === 'published');

        return [
            'starts_at' => $startsAt,
            'ends_at' => $startsAt === null ? null : date('Y-m-d H:i:s', ((int) strtotime($startsAt)) + ($durationMinutes * 60)),
        ];
    }

    private function createdExamMessage(string $title, string $className, int $learnerCount, string $status, ?string $startsAt, ?string $endsAt, int $durationMinutes): string
    {
        $visibility = $status === 'published' ? 'published for learners' : 'saved as draft';
        $starts = $startsAt !== null ? ' Starts ' . \short_datetime($startsAt) . '.' : '';
        $closes = $endsAt !== null ? ' Closes ' . \short_datetime($endsAt) . '.' : '';
        $learners = ' ' . $learnerCount . ' active ' . ($learnerCount === 1 ? 'learner' : 'learners') . ' can see it.';

        if ($status !== 'published') {
            $learners = ' Learners will not see it until it is published.';
        } elseif ($learnerCount === 0) {
            $learners = ' No active learners are currently assigned to this stream, so students will not see it yet.';
        }

        return 'Exam "' . $title . '" was created successfully and ' . $visibility . ' in ' . $className . '.' . $learners . ' Duration: ' . $durationMinutes . ' minutes.' . $starts . $closes;
    }

    private function friendlyFailureDetail(\Throwable $throwable): string
    {
        if (filter_var(\env_value('APP_DEBUG', false), FILTER_VALIDATE_BOOL)) {
            return $throwable->getMessage();
        }

        return 'Please check the form and try again.';
    }
}
