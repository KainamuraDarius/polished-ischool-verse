<?php

declare(strict_types=1);

namespace ISchoolNotes\Middleware;

use ISchoolNotes\Core\App;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;

final class AuthMiddleware
{
    public function __invoke(Request $request, App $app): bool
    {
        if (Session::get('user') !== null) {
            return true;
        }

        if ($request->wantsJson()) {
            Response::json(['ok' => false, 'message' => 'Authentication required.'], 401);
            return false;
        }

        Response::redirect('/login');
        return false;
    }
}
