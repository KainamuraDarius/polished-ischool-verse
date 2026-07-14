<?php

declare(strict_types=1);

namespace ISchoolNotes\Controllers;

use ISchoolNotes\Core\Controller;
use ISchoolNotes\Core\Request;
use ISchoolNotes\Core\Response;

final class HealthController extends Controller
{
    public function show(Request $request): void
    {
        Response::json([
            'ok' => true,
            'module' => 'iSchool Notes',
            'status' => 'ready',
        ]);
    }
}
