<?php

declare(strict_types=1);

namespace ISchoolNotes\Middleware;

use ISchoolNotes\Core\App;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\Session;
use ISchoolNotes\Core\View;

final class RoleMiddleware
{
    public function __construct(private readonly array $roles)
    {
    }

    public function __invoke(Request $request, App $app): bool
    {
        $user = Session::get('user');
        $role = is_array($user) ? ($user['role'] ?? null) : null;

        if (in_array($role, $this->roles, true)) {
            return true;
        }

        if ($request->wantsJson()) {
            Response::json(['ok' => false, 'message' => 'You are not allowed to access this resource.'], 403);
            return false;
        }

        Response::html(View::render('errors/403', [], 'layouts/auth'), 403);
        return false;
    }
}
