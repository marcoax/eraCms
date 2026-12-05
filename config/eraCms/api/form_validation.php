<?php

return [
    'user-update-password' => [
        'current_password' => ['required', 'string'],
    ],
    'user-update' => [
        'email' => ['required', 'email'],
        'current_password' => ['required', 'string'],
    ],
];
