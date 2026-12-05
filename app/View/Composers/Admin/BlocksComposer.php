<?php

namespace App\View\Composers\Admin;

use App\eraCms\Admin\Helpers\AdminModalDataMapper;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use Illuminate\View\View;

class BlocksComposer
{
    public function compose(View $view): void
    {
        $section = AdminSectionConfig::forSection('blocks');
        $view->with([
            'blockSectionConfig' => $section,
            'blockConfig' => new AdminModalDataMapper(getModelFromString($section->modelName()))->mapper(),
            'blockModalConfig' => $section->forModal(),
        ]);
    }
}
