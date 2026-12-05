<?php

namespace App\eraCms\Domain\Admin\Service;

use App\Models\AdminUser;
use App\Models\User;

/**
 * The rules governing who a super user may impersonate.
 *
 * Deliberately free of session and authentication access: it is handed the
 * acting identity, the target and whether an impersonation is already running,
 * and answers yes or no. The check that the actor is a super user at all lives
 * in the `adminimpersonate` middleware and in the section configuration.
 */
class ImpersonationAcl
{
    public function allows(
        AdminUser $actor,
        AdminUser|User $target,
        bool $targetIsSuperUser,
        bool $impersonationInProgress,
    ): bool {
        if ($impersonationInProgress) {
            return false;
        }

        if (! $target instanceof AdminUser) {
            return true;
        }

        if ($actor->getKey() === $target->getKey()) {
            return false;
        }

        return ! $targetIsSuperUser;
    }
}
