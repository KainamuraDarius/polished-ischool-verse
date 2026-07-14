#!/usr/bin/env php
<?php

declare(strict_types=1);

use ISchoolNotes\Core\Database;
use ISchoolNotes\Core\Env;

require dirname(__DIR__) . '/bootstrap/autoload.php';

Env::load(dirname(__DIR__) . '/.env');

$config = require dirname(__DIR__) . '/config/database.php';

try {
    $pdo = Database::connect($config);
    $files = glob(dirname(__DIR__) . '/database/migrations/*.sql') ?: [];
    sort($files);

    foreach ($files as $file) {
        echo 'Migrating ' . basename($file) . PHP_EOL;
        $pdo->exec((string) file_get_contents($file));
    }

    echo 'Migrations complete.' . PHP_EOL;
} catch (Throwable $throwable) {
    fwrite(STDERR, 'Migration failed: ' . $throwable->getMessage() . PHP_EOL);
    exit(1);
}
