<?php

namespace App\eraCms\Admin\Middleware;

/**
 * Authorizes the admin list export: the section role, the export action and a
 * section that actually declares exportable fields.
 *
 * The requested format plays no part — it is a preference of whoever downloads,
 * not a privilege level.
 */
class AdminExportRole extends AdminRole
{
    public function canAccess(): bool
    {
        return parent::canAccess()
            && $this->canDoAction('export')
            && $this->hasExportableFields();
    }

    private function hasExportableFields(): bool
    {
        return $this->context->config->exportableFields() !== [];
    }
}
