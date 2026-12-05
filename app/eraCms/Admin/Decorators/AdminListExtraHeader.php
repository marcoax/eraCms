<?php

namespace App\eraCms\Admin\Decorators;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use Illuminate\Support\Str;

class AdminListExtraHeader
{
    private const string COMPONENT_NAMESPACE = "App\View\Components\Admin\Lists\\";

    private const string COMPONENT_VIEW_PREFIX = 'admin.lists.';

    public function __construct(private AdminSectionConfig $section) {}

    public function exists(): bool
    {
        return $this->section->customListHeader() !== null || class_exists($this->conventionalComponentClass());
    }

    public function componentName(): string
    {
        return $this->section->customListHeader()
            ?? self::COMPONENT_VIEW_PREFIX.Str::lower($this->section->modelName()).'-extra-features';
    }

    private function conventionalComponentClass(): string
    {
        return self::COMPONENT_NAMESPACE.ucfirst(Str::camel($this->section->modelName())).'ExtraFeatures';
    }
}
