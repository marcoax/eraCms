<?php

namespace App\eraCms\Admin\Middleware;

class AdminEditRole extends AdminRole
{
    /**
     * The administrators section is reachable by its section roles and, beyond
     * them, by an admin user opening their own record — never by anyone who is
     * not a super user when the record is one. A `read_only` section refuses it to everyone.
     */
    public function canAccess(): bool
    {
        if (! $this->isWritable()) {
            return false;
        }

        if (cmsUserHasRole('su')) {
            return true;
        }

        if ($this->context->section === 'adminusers') {
            return ($this->hasSectionRole() || $this->isOwnRecord()) && $this->canReachTarget();
        }

        return $this->hasSectionRole();
    }
}
