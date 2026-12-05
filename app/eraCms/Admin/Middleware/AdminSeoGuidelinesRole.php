<?php

namespace App\eraCms\Admin\Middleware;

class AdminSeoGuidelinesRole extends AdminGeneratorRole
{
    public function canAccess(): bool
    {
        return cmsUserHasRole('su') && parent::canAccess();
    }
}
