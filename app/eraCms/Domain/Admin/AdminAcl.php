<?php

namespace App\eraCms\Domain\Admin;

use Illuminate\Support\Facades\Auth;

trait AdminAcl
{
    /**
     * @param  array<string, mixed>|AdminSectionConfig  $section
     */
    public function canViewSection(array|AdminSectionConfig $section): bool
    {
        $roles = $section instanceof AdminSectionConfig ? $section->roles() : ($section['roles'] ?? null);

        return $roles === null || $this->hasRole($roles);
    }

    public function canManageSection(AdminSectionConfig $section): bool
    {
        return $this->hasRole('su') || $this->canViewSection($section);
    }

    public function canSelectFromSection(AdminSectionConfig $section): bool
    {
        $roles = $section->selectRoles();

        return $this->hasRole('su') || $roles === null || $this->hasRole($roles);
    }

    public function isSu(): bool
    {
        return Auth::guard('admin')->user()->hasRole(['su']);
    }

    public function isAdmin(): bool
    {
        return Auth::guard('admin')->user()->hasRole(['su', 'admin']);
    }

    public function hideEditRole(): bool
    {
        return ! $this->isAdmin();
    }

    public function canDelete(): bool
    {
        return Auth::guard('admin')->user()->hasRole(['su', 'admin']);
    }

    public function roleFilter(): string
    {
        if (request()->has('type')) {
            return ' name = "user" ';
        }

        return ($this->isSu()) ? '' : 'name != "su"';
    }

    public function action(string $action, AdminSectionConfig $section): mixed
    {
        $value = $section->actionSetting($action);

        if (! $value) {
            return false;
        }
        if ($this->isSu()) {
            return true;
        }
        if (! is_array($value)) {
            return $value;
        }
        if (data_get($value, 'roles')) {
            return cmsUserHasRole($value);
        }

        if (data_get($value, 'action')) {
            $method = data_get($value, 'action');
            if (method_exists($this, $action.ucfirst($method))) {
                return $this->{$action.ucfirst($method)}();
            }
        }

        return false;
    }
}
