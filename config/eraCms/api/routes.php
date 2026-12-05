<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin API
    |--------------------------------------------------------------------------
    |
    | enabled: registers /api/admin/v1. When off its routes are not
    | registered and every /api/admin/v1 path answers 404 as JSON:API. The
    | admin's own session API (routes/admin/api.php) does not depend on it.
    |
    | token_roles: the roles that let an operator generate API tokens from
    | their profile and call /api/admin/v1 with them. Checked on every
    | request, so removing the role stops the operator's tokens too. With the
    | Admin API off nobody generates tokens and the profile hides the field;
    | a super user can still list and revoke existing ones.
    |
    */
    'admin' => [
        'enabled' => true,
        'token_roles' => ['su', 'admin'],
        'rate_limit' => 60,
    ],
];
