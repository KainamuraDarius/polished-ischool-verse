<?php

declare(strict_types=1);

use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;
use ISchoolNotes\Middleware\AuthMiddleware;
use ISchoolNotes\Middleware\CsrfMiddleware;

$router = $app->router();

$router->post('/api/notes/autosave', function (Request $request): void {
    Response::json([
        'ok' => true,
        'message' => 'Autosave endpoint reserved for Phase 5.',
    ]);
}, [new CsrfMiddleware(), new AuthMiddleware()]);
