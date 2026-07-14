<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers\Teacher;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Repositories\NoteRepository;
use ISchoolNotes\Repositories\TeacherWorkspaceRepository;

final class ClassController extends Controller
{
    public function index(Request $request): void
    {
        $user = $this->user();
        $repo = new TeacherWorkspaceRepository($this->app->db());

        $this->view('teacher/classes/index', [
            'title' => 'My Classes',
            'user' => $user,
            'classes' => $repo->classes((int) $user['id']),
        ]);
    }

    public function show(Request $request, string $id): void
    {
        $user = $this->user();
        $repo = new TeacherWorkspaceRepository($this->app->db());
        $noteRepo = new NoteRepository($this->app->db());
        $class = $repo->classDetail((int) $id, (int) $user['id']);

        if ($class === null) {
            Response::redirect('/teacher/classes');
            return;
        }

        $this->view('teacher/classes/show', [
            'title' => $class['display_name'] . ' · ' . $class['name'],
            'user' => $user,
            'class' => $class,
            'chapters' => $noteRepo->chaptersForSubject((int) $class['subject_id'], (int) $class['senior_level']),
            'topics' => $noteRepo->topicsForSubject((int) $class['subject_id'], (int) $class['senior_level']),
            'notes' => $repo->learnerNotesForClass((int) $class['subject_id'], (int) $class['learning_group_id'], (int) $user['id']),
            'assignments' => $repo->assignmentsForSubject((int) $class['subject_id'], (int) $user['id'], (int) $class['learning_group_id']),
            'exams' => $repo->examsForSubject((int) $class['subject_id'], (int) $user['id'], (int) $class['learning_group_id']),
            'flash' => flash('status'),
            'error' => flash('error'),
        ]);
    }

    private function user(): array
    {
        $user = Session::get('user');
        return is_array($user) ? $user : [];
    }
}
