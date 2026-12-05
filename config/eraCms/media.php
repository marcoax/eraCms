<?php

return [
    'image' => [
        'extensions' => ['jpeg', 'png', 'jpg', 'gif', 'webp'],
        'max_kilobytes' => 2048,
        'max_dimension' => 3000,
    ],
    'avatar' => [
        'max_kilobytes' => 500,
        'max_dimension' => 1000,
    ],
    'document' => [
        'extensions' => ['pdf', 'zip', 'doc'],
        'max_kilobytes' => 2048,
    ],
    'allowed_extensions' => ['jpeg', 'png', 'jpg', 'gif', 'webp', 'avif', 'pdf', 'zip', 'doc'],
];
