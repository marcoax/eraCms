<?php

namespace App\View\Composers\Admin;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Tools\Media\MediaUploadConstraints;
use Illuminate\View\View;

class FileManagerComposer
{
    public function compose(View $view): void
    {
        $library = AdminSectionConfig::forSection('media');
        $view->with([
            'fileManagerUploadTexts' => admin_upload_texts(MediaUploadConstraints::mixed()),
            'canManageMedia' => $library !== null && auth_user('admin')?->canManageSection($library) === true,
        ]);
    }
}
