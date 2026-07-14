<?php

declare(strict_types=1);

return [
    'csrf_token_name' => env_value('CSRF_TOKEN_NAME', '_token'),
    'session' => [
        'name' => env_value('SESSION_NAME', 'ischool_notes_session'),
        'secure' => filter_var(env_value('SESSION_SECURE', false), FILTER_VALIDATE_BOOL),
        'httponly' => true,
        'samesite' => 'Lax',
    ],
];
