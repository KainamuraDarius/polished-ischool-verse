<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers\Student;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Repositories\DashboardRepository;
use ISchoolNotes\Repositories\ExamRepository;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        $user = Session::get('user');
        $examRepo = new ExamRepository($this->app->db());
        $examRepo->submitExpiredAttemptsForStudent((int) $user['id']);

        $repo = new DashboardRepository($this->app->db());
        $data = $repo->studentDashboard((int) $user['id']);

        $this->view('student/dashboard', [
            'title' => 'Student Dashboard',
            'user' => $user,
            ...$data,
        ]);
    }
}
