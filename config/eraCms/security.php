<?php

return [
    /*
     * Password minimum length. Never applied below PasswordRules::MIN_LENGTH_FLOOR.
     */
    'password_min_length' => env('ERACMS_PASSWORD_MIN_LENGTH', 8),

    /*
     * Allowed redirect to path.
     */
    'https' => env('APP_HTTPS', false),

    'redirectTo' => [
        'cart',
        'order-submit',
        'cart/address',
    ],
];
