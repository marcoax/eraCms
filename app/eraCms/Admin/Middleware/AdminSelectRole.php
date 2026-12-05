<?php

namespace App\eraCms\Admin\Middleware;

/**
 * Guards a JSON read that only offers a section's records to pick from another form — the
 * Media Library grid — by the section `select_roles` instead of the roles that manage it.
 */
class AdminSelectRole extends AdminJsonStoreRole
{
    public function canAccess(): bool
    {
        return auth_user('admin')->canSelectFromSection($this->context->config);
    }
}
