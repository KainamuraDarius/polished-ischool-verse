<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers\Student;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Repositories\AttachmentRepository;
use ISchoolNotes\Repositories\ExamRepository;
use ISchoolNotes\Services\UploadService;

final class ExamController extends Controller
{
    public function index(Request $request): void
    {
        $user = $this->user();
        $repo = new ExamRepository($this->app->db());
        $repo->submitExpiredAttemptsForStudent((int) $user['id']);

        $this->view('student/exams/index', [
            'title' => 'Exams',
            'user' => $user,
            'exams' => $repo->publishedExamsForStudent((int) $user['id']),
            'flash' => flash('status'),
        ]);
    }

    public function show(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new ExamRepository($this->app->db());
        $exam = $repo->findPublishedForStudent((int) $id, (int) $user['id']);

        if ($exam === null) {
            Response::redirect('/student/exams');
            return;
        }

        $submitted = $repo->isSubmitted((int) $exam['id'], (int) $user['id']);

        if (! $submitted && $repo->startsInFuture($exam)) {
            $this->view('student/exams/unavailable', [
                'title' => 'Exam Not Open',
                'user' => $user,
                'exam' => $exam,
                'state' => 'scheduled',
            ]);
            return;
        }

        $startedAt = $repo->startedAt((int) $exam['id'], (int) $user['id']);

        if (! $submitted && $repo->hasEnded($exam)) {
            if ($startedAt === null) {
                $this->view('student/exams/unavailable', [
                    'title' => 'Exam Missed',
                    'user' => $user,
                    'exam' => $exam,
                    'state' => 'missed',
                ]);
                return;
            }

            $this->prepareQuestions($repo, $exam, (int) $user['id']);
            $repo->submitExam((int) $exam['id'], (int) $user['id']);
            Session::set('_flash.status', 'The exam time ended. Your saved work was submitted and is waiting for teacher review.');
            $submitted = true;
        }

        $questions = $this->prepareQuestions($repo, $exam, (int) $user['id']);
        $remainingSeconds = $repo->remainingSeconds($exam, $repo->startedAt((int) $exam['id'], (int) $user['id']));

        if (! $submitted && $remainingSeconds <= 0) {
            $repo->submitExam((int) $exam['id'], (int) $user['id']);
            Session::set('_flash.status', 'Time ended. Your exam was auto-submitted and is waiting for teacher review.');
            $questions = $this->prepareQuestions($repo, $exam, (int) $user['id']);
            $submitted = true;
        }

        $this->view('student/exams/show', [
            'title' => 'Exam Workspace',
            'user' => $user,
            'exam' => $exam,
            'questions' => $questions,
            'remaining_seconds' => $remainingSeconds,
            'submitted' => $submitted,
            'flash' => flash('status'),
        ]);
    }

    public function save(Request $request, string $id): void
    {
        $this->saveExam($request, (int) $id, false);
    }

    public function autosave(Request $request, string $id): void
    {
        $this->saveExam($request, (int) $id, false, true);
    }

    public function submit(Request $request, string $id): void
    {
        $this->saveExam($request, (int) $id, true);
    }

    private function saveExam(Request $request, int $examId, bool $submit, bool $json = false): void
    {
        $user = $this->user();
        $repo = new ExamRepository($this->app->db());
        $attachments = new AttachmentRepository($this->app->db());
        $uploadService = new UploadService($this->app->config('uploads'));
        $exam = $repo->findPublishedForStudent($examId, (int) $user['id']);

        if ($exam === null) {
            $json ? Response::json(['ok' => false, 'message' => 'Exam not found.'], 404) : Response::redirect('/student/exams');
            return;
        }

        if (! $repo->isSubmitted($examId, (int) $user['id']) && $repo->startsInFuture($exam)) {
            if ($json) {
                Response::json([
                    'ok' => false,
                    'message' => 'This exam has not opened yet.',
                    'availability_status' => 'scheduled',
                ], 423);
                return;
            }

            Session::set('_flash.status', 'This exam has not opened yet.');
            Response::redirect('/student/exams');
            return;
        }

        $startedAt = $repo->startedAt($examId, (int) $user['id']);

        if (! $repo->isSubmitted($examId, (int) $user['id']) && $repo->hasEnded($exam) && $startedAt === null) {
            if ($json) {
                Response::json([
                    'ok' => false,
                    'message' => 'This exam window has closed. The attempt is marked as missed.',
                    'availability_status' => 'missed',
                ], 423);
                return;
            }

            Session::set('_flash.status', 'This exam window has closed. The attempt is marked as missed.');
            Response::redirect('/student/exams/' . $examId);
            return;
        }

        $this->prepareQuestions($repo, $exam, (int) $user['id']);

        if (! $repo->isSubmitted($examId, (int) $user['id'])) {
            $texts = $_POST['answer_text'] ?? [];
            $canvases = $_POST['annotation_json'] ?? [];
            $choices = $_POST['objective_choice'] ?? [];

            foreach ($repo->questions($examId) as $question) {
                $questionId = (int) $question['id'];
                $answer = $repo->ensureAnswer($examId, $questionId, (int) $user['id']);
                $settings = $this->questionSettings($question);
                $isObjective = ($settings['question_type'] ?? 'structured') === 'objective';
                $text = is_array($texts) ? (string) ($texts[$questionId] ?? '') : '';
                $choice = is_array($choices) ? strtoupper((string) ($choices[$questionId] ?? '')) : '';
                $canvasJson = is_array($canvases) ? (string) ($canvases[$questionId] ?? '{}') : '{}';
                $annotation = json_decode($canvasJson, true);
                $annotation = is_array($annotation) ? $annotation : [];

                $repo->saveAnswer(
                    (int) $answer['id'],
                    (int) $user['id'],
                    $isObjective ? ['choice' => $choice] : ['text' => $text],
                    $isObjective ? [] : $annotation
                );

                if (! $json && ! $isObjective) {
                    try {
                        foreach ($uploadService->storeMany($request->file('attachments_' . $questionId)) as $stored) {
                            $attachments->create([
                                'target_type' => 'exam_answer',
                                'target_id' => (int) $answer['id'],
                                'uploaded_by' => (int) $user['id'],
                                ...$stored,
                            ]);
                        }
                    } catch (\Throwable $throwable) {
                        Session::set('_flash.error', $throwable->getMessage());
                    }
                }
            }

            $remainingSeconds = $repo->remainingSeconds($exam, $repo->startedAt($examId, (int) $user['id']));

            if ($submit || $remainingSeconds <= 0) {
                $repo->submitExam($examId, (int) $user['id']);
            }
        }

        if ($json) {
            Response::json([
                'ok' => true,
                'submitted' => $repo->isSubmitted($examId, (int) $user['id']),
                'remaining_seconds' => $repo->remainingSeconds($exam, $repo->startedAt($examId, (int) $user['id'])),
                'message' => 'Saved',
            ]);
            return;
        }

        Session::set('_flash.status', $submit ? 'Exam submitted successfully. Your answers are locked and waiting for teacher review.' : 'Exam progress saved. You can still edit while time remains.');
        Response::redirect('/student/exams/' . $examId);
    }

    private function prepareQuestions(ExamRepository $repo, array $exam, int $studentId): array
    {
        $questions = [];

        foreach ($repo->questions((int) $exam['id']) as $question) {
            $answer = $repo->ensureAnswer((int) $exam['id'], (int) $question['id'], $studentId);
            $question['answer'] = $answer;
            $question['settings_data'] = $this->questionSettings($question);
            $question['attachments'] = (new AttachmentRepository($this->app->db()))->forTarget('exam_answer', (int) $answer['id']);
            $question['teacher_annotation'] = $repo->teacherAnnotationForAnswer((int) $answer['id']);
            $question['grade'] = $repo->gradeForAnswer((int) $answer['id']);
            $questions[] = $question;
        }

        return $questions;
    }

    private function questionSettings(array $question): array
    {
        $decoded = json_decode((string) ($question['settings'] ?? '{}'), true);
        return is_array($decoded) ? $decoded : [];
    }

    private function user(): array
    {
        $user = Session::get('user');
        return is_array($user) ? $user : [];
    }
}
