<?php

declare(strict_types=1);

use ISchoolNotes\Controllers\AuthController;
use ISchoolNotes\Controllers\AttachmentController;
use ISchoolNotes\Controllers\HealthController;
use ISchoolNotes\Controllers\HomeController;
use ISchoolNotes\Controllers\Student\AssignmentController as StudentAssignmentController;
use ISchoolNotes\Controllers\Student\DashboardController as StudentDashboardController;
use ISchoolNotes\Controllers\Student\ExamController as StudentExamController;
use ISchoolNotes\Controllers\Student\NoteController as StudentNoteController;
use ISchoolNotes\Controllers\Teacher\AssignmentController as TeacherAssignmentController;
use ISchoolNotes\Controllers\Teacher\ClassController as TeacherClassController;
use ISchoolNotes\Controllers\Teacher\DashboardController as TeacherDashboardController;
use ISchoolNotes\Controllers\Teacher\ExamController as TeacherExamController;
use ISchoolNotes\Controllers\Teacher\NoteController as TeacherNoteController;
use ISchoolNotes\Middleware\AuthMiddleware;
use ISchoolNotes\Middleware\CsrfMiddleware;
use ISchoolNotes\Middleware\RoleMiddleware;

$router = $app->router();

$csrf = new CsrfMiddleware();
$auth = new AuthMiddleware();

$router->get('/', [HomeController::class, 'index']);
$router->get('/health', [HealthController::class, 'show']);
$router->get('/login', [AuthController::class, 'create']);
$router->post('/login', [AuthController::class, 'store'], [$csrf]);
$router->post('/logout', [AuthController::class, 'destroy'], [$csrf, $auth]);
$router->get('/attachments/{id}', [AttachmentController::class, 'show'], [$auth]);

$router->get('/student/dashboard', [StudentDashboardController::class, 'index'], [
    $auth,
    new RoleMiddleware(['student']),
]);

$router->get('/student/subjects', [StudentNoteController::class, 'subjects'], [
    $auth,
    new RoleMiddleware(['student']),
]);

$router->get('/student/subjects/{id}', [StudentNoteController::class, 'subject'], [
    $auth,
    new RoleMiddleware(['student']),
]);

$router->get('/student/notes', [StudentNoteController::class, 'index'], [
    $auth,
    new RoleMiddleware(['student']),
]);

$router->get('/student/notes/create', [StudentNoteController::class, 'create'], [
    $auth,
    new RoleMiddleware(['student']),
]);

$router->post('/student/notes', [StudentNoteController::class, 'store'], [
    $csrf,
    $auth,
    new RoleMiddleware(['student']),
]);

$router->get('/student/notes/{id}', [StudentNoteController::class, 'show'], [
    $auth,
    new RoleMiddleware(['student']),
]);

$router->post('/student/notes/{id}', [StudentNoteController::class, 'update'], [
    $csrf,
    $auth,
    new RoleMiddleware(['student']),
]);

$router->post('/student/notes/{id}/autosave', [StudentNoteController::class, 'autosave'], [
    $csrf,
    $auth,
    new RoleMiddleware(['student']),
]);

$router->post('/student/notes/{id}/progress', [StudentNoteController::class, 'progress'], [
    $csrf,
    $auth,
    new RoleMiddleware(['student']),
]);

$router->get('/student/assignments', [StudentAssignmentController::class, 'index'], [
    $auth,
    new RoleMiddleware(['student']),
]);

$router->get('/student/assignments/{id}', [StudentAssignmentController::class, 'show'], [
    $auth,
    new RoleMiddleware(['student']),
]);

$router->post('/student/assignments/{id}/save', [StudentAssignmentController::class, 'save'], [
    $csrf,
    $auth,
    new RoleMiddleware(['student']),
]);

$router->post('/student/assignments/{id}/submit', [StudentAssignmentController::class, 'submit'], [
    $csrf,
    $auth,
    new RoleMiddleware(['student']),
]);

$router->get('/student/exams', [StudentExamController::class, 'index'], [
    $auth,
    new RoleMiddleware(['student']),
]);

$router->get('/student/exams/{id}', [StudentExamController::class, 'show'], [
    $auth,
    new RoleMiddleware(['student']),
]);

$router->post('/student/exams/{id}/save', [StudentExamController::class, 'save'], [
    $csrf,
    $auth,
    new RoleMiddleware(['student']),
]);

$router->post('/student/exams/{id}/autosave', [StudentExamController::class, 'autosave'], [
    $csrf,
    $auth,
    new RoleMiddleware(['student']),
]);

$router->post('/student/exams/{id}/submit', [StudentExamController::class, 'submit'], [
    $csrf,
    $auth,
    new RoleMiddleware(['student']),
]);

$router->get('/teacher/dashboard', [TeacherDashboardController::class, 'index'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/classes', [TeacherClassController::class, 'index'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/classes/{id}', [TeacherClassController::class, 'show'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/notes', [TeacherNoteController::class, 'index'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/notes/create', [TeacherNoteController::class, 'create'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->post('/teacher/notes', [TeacherNoteController::class, 'store'], [
    $csrf,
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/notes/{id}/edit', [TeacherNoteController::class, 'edit'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->post('/teacher/notes/{id}/edit', [TeacherNoteController::class, 'update'], [
    $csrf,
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->post('/teacher/notes/{id}/archive', [TeacherNoteController::class, 'archive'], [
    $csrf,
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/assignments', [TeacherAssignmentController::class, 'index'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/assignments/create', [TeacherAssignmentController::class, 'create'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->post('/teacher/assignments', [TeacherAssignmentController::class, 'store'], [
    $csrf,
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/assignments/{id}/edit', [TeacherAssignmentController::class, 'edit'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->post('/teacher/assignments/{id}/edit', [TeacherAssignmentController::class, 'update'], [
    $csrf,
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->post('/teacher/assignments/{id}/archive', [TeacherAssignmentController::class, 'archive'], [
    $csrf,
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/assignments/{id}/submissions', [TeacherAssignmentController::class, 'submissions'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/answers/{id}/mark', [TeacherAssignmentController::class, 'mark'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->post('/teacher/answers/{id}/mark', [TeacherAssignmentController::class, 'saveMark'], [
    $csrf,
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/exams', [TeacherExamController::class, 'index'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/exams/create', [TeacherExamController::class, 'create'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->post('/teacher/exams', [TeacherExamController::class, 'store'], [
    $csrf,
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/exams/{id}/edit', [TeacherExamController::class, 'edit'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/exams/{id}/attempts', [TeacherExamController::class, 'attempts'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->get('/teacher/exams/{id}/attempts/{student_id}/mark', [TeacherExamController::class, 'markAttempt'], [
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->post('/teacher/exams/{id}/attempts/{student_id}/mark', [TeacherExamController::class, 'saveAttemptMark'], [
    $csrf,
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->post('/teacher/exams/{id}/edit', [TeacherExamController::class, 'update'], [
    $csrf,
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);

$router->post('/teacher/exams/{id}/archive', [TeacherExamController::class, 'archive'], [
    $csrf,
    $auth,
    new RoleMiddleware(['teacher', 'admin']),
]);
