<?php

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

function isSu(): bool
{
    return cmsUserHasRole('su');
}

function cmsUserHasRole(array|string $role): bool
{
    return auth_user('admin')?->hasRole($role) ?? false;
}

/**
 * Whether the record is the admin user's own.
 *
 * Ownership is the id comparison and nothing else: a role that grants access to
 * records the user does not own is the caller's rule to express, not this one's.
 */
function cmsUserIsOwner(int|string|null $modelId, int|string $userId): bool
{
    return $modelId !== null && (string) $modelId === (string) $userId;
}

function auth_user(string $guard = ''): ?Authenticatable
{
    return $guard !== '' ? auth($guard)->user() : auth()->user();
}

function cmsUserValidateRoles(mixed $data): bool
{
    $roles = data_get($data, 'roles');

    if ($roles === null || $roles === false || $roles === '' || $roles === []) {
        return true;
    }

    return (is_string($roles) || is_array($roles)) && cmsUserHasRole($roles);
}

function cmsUserValidateActionRoles(array $actionList): Collection
{
    return collect($actionList)->filter(
        fn (mixed $item): bool => (bool) $item && cmsUserValidateRoles($item)
    );
}
