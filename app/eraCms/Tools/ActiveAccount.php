<?php

namespace App\eraCms\Tools;

/**
 * The single definition of the active-account rule for credential lookups.
 *
 * Login and password recovery pass their credentials through this class, so a
 * deactivated account can neither sign in nor receive or complete a reset.
 */
class ActiveAccount
{
    /**
     * @param  array<string, mixed>  $credentials
     * @return array<string, mixed>
     */
    public static function credentials(array $credentials): array
    {
        return [...$credentials, 'is_active' => 1];
    }
}
