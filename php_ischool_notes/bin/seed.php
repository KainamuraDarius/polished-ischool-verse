#!/usr/bin/env php
<?php

declare(strict_types=1);

use ISchoolNotes\Core\Database;
use ISchoolNotes\Core\Env;

require dirname(__DIR__) . '/bootstrap/autoload.php';

Env::load(dirname(__DIR__) . '/.env');

$config = require dirname(__DIR__) . '/config/database.php';
$seed = dirname(__DIR__) . '/database/seeds/demo_secondary_school.sql';

try {
    $pdo = Database::connect($config);

    echo 'Seeding demo secondary-school Module B data.' . PHP_EOL;
    $pdo->exec((string) file_get_contents($seed));
    echo 'Seed complete.' . PHP_EOL;
    echo 'Teacher: T-1001 / TeacherDemo123' . PHP_EOL;
    echo 'Student: 25-17442 / StudentDemo123 (Senior Two East)' . PHP_EOL;
    echo 'Student: 25-17443 / StudentDemo123 (Senior Two West)' . PHP_EOL;
} catch (Throwable $throwable) {
    fwrite(STDERR, 'Seed failed: ' . $throwable->getMessage() . PHP_EOL);
    exit(1);
}
