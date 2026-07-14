<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Services\AuthService;

final class HomeController extends Controller
{
    public function index(Request $request): void
    {
        $user = Session::get('user');

        if (is_array($user)) {
            Response::redirect(AuthService::dashboardPathFor($user));
            return;
        }

        Response::redirect('/login');
    }
}
