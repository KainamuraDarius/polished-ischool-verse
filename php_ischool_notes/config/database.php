<?php

declare(strict_types=1);

return [
    'host' => env_value('DB_HOST', '127.0.0.1'),
    'port' => (int) env_value('DB_PORT', 5432),
    'name' => env_value('DB_NAME', 'ischool_notes_php'),
    'user' => env_value('DB_USER', 'ischool_notes'),
    'password' => env_value('DB_PASSWORD', ''),
    'charset' => 'utf8',
];
