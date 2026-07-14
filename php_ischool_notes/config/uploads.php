<?php

declare(strict_types=1);

return [
    'max_bytes' => (int) env_value('UPLOAD_MAX_BYTES', 67108864),
    'allowed_extensions' => ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'mp4', 'mp3', 'wav', 'docx'],
    'allowed_mime_prefixes' => ['image/', 'video/', 'audio/'],
    'allowed_mime_exact' => [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ],
];
