<?php

declare(strict_types=1);

use ISchoolNotes\Core\Response;
use ISchoolNotes\Core\View;

define('ISCHOOL_NOTES_START', microtime(true));

$app = require dirname(__DIR__) . '/bootstrap/app.php';

try {
    $app->run();
} catch (Throwable $exception) {
    $debug = (bool) $app->config('app.debug', false);
    http_response_code(500);

    if ($debug) {
        echo '<pre>' . htmlspecialchars((string) $exception, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
        return;
    }

    Response::html(View::render('errors/500', [], 'layouts/auth'), 500);
}
