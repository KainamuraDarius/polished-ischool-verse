<?php

declare(strict_types=1);

return [
    'name' => env_value('APP_NAME', 'iSchool Notes'),
    'env' => env_value('APP_ENV', 'production'),
    'debug' => filter_var(env_value('APP_DEBUG', false), FILTER_VALIDATE_BOOL),
    'url' => env_value('APP_URL', 'http://127.0.0.1:8080'),
    'timezone' => env_value('APP_TIMEZONE', 'Africa/Nairobi'),
    'base_path' => dirname(__DIR__),
];
