<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Repositories\UserRepository;
use ISchoolNotes\Services\AuthService;

final class AuthController extends Controller
{
    public function create(Request $request): void
    {
        $this->view('auth/login', [
            'title' => 'Sign in',
            'error' => flash('error'),
        ], 'layouts/auth');
    }

    public function store(Request $request): void
    {
        $loginId = trim((string) $request->input('login_id'));
        $password = (string) $request->input('password');

        Session::set('_old', ['login_id' => $loginId]);

        if ($loginId === '' || $password === '') {
            Session::set('_flash.error', 'Enter your school ID and password.');
            Response::redirect('/login');
            return;
        }

        $service = new AuthService(new UserRepository($this->app->db()));

        if (! $service->attempt($loginId, $password)) {
            Session::set('_flash.error', 'These credentials do not match our records.');
            Response::redirect('/login');
            return;
        }

        $user = Session::get('user');
        Response::redirect(AuthService::dashboardPathFor(is_array($user) ? $user : []));
    }

    public function destroy(Request $request): void
    {
        Session::destroy();
        Response::redirect('/login');
    }
}
