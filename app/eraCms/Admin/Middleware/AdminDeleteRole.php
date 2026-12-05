<?php

namespace App\eraCms\Admin\Middleware;

class AdminDeleteRole extends AdminRole
{
    public function canDelete(): bool
    {
        return $this->isWritable() && $this->canAccess() && $this->canDoAction('delete');
    }
}
