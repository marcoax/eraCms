<?php

namespace App\eraCms\Admin\Middleware;

/**
 * Authorizes a new record form and page duplication: section role, writable section, and the copy action for duplication.
 */
class AdminCreateRole extends AdminRole
{
    public function canAccess(): bool
    {
        return parent::canAccess() && $this->isWritable()
            && (! $this->request->routeIs('admin_duplicate') || $this->canDoAction('copy'));
    }
}
