<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\Models\Media;

class FileManagerComponent extends ViewComponent
{
    public function resolveViewName(): string
    {
        return $this->viewName = 'admin.inputs.container_manager';
    }

    public function viewBag(): array
    {
        $this->viewBag = parent::viewBag();
        $media = Media::where('id', $this->value)->first();
        $this->addItemToBag('media', $media);
        $this->addItemToBag('locale', $this->locale);
        $this->addItemToBag('canOpenLibrary', $this->canOpenLibrary());

        return $this->viewBag;
    }

    /**
     * The Media Library grid answers the `select_roles` of the `media` section (AdminSelectRole):
     * the button offers it to the same operators.
     */
    private function canOpenLibrary(): bool
    {
        $library = AdminSectionConfig::forSection('media');

        return $library !== null && auth_user('admin')->canSelectFromSection($library);
    }
}
