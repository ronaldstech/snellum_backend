<?php

declare(strict_types=1);

return [
    'max_bytes' => 10 * 1024 * 1024, // 10 MB
    'profile_dir' => dirname(__DIR__) . '/public/uploads/profile',
    'allowed_mime_to_ext' => [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ],
    'ext_to_mime' => [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    ],
];
