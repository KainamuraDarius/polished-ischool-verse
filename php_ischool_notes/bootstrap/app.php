<?php

declare(strict_types=1);

use ISchoolNotes\Core\App;
use ISchoolNotes\Core\Env;
use ISchoolNotes\Core\Session;

require __DIR__ . '/autoload.php';

Env::load(dirname(__DIR__) . '/.env');

$config = [
    'app' => require dirname(__DIR__) . '/config/app.php',
    'database' => require dirname(__DIR__) . '/config/database.php',
    'security' => require dirname(__DIR__) . '/config/security.php',
    'uploads' => require dirname(__DIR__) . '/config/uploads.php',
];

date_default_timezone_set((string) $config['app']['timezone']);

Session::start($config['security']['session']);

$app = new App($config);

require dirname(__DIR__) . '/routes/web.php';
require dirname(__DIR__) . '/routes/api.php';

return $app;
