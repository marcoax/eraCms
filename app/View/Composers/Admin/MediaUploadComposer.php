<?php

namespace App\View\Composers\Admin;

use Illuminate\View\View;

class MediaUploadComposer
{
    public function compose(View $view): void
    {
        $constraints = $view->getData()['sectionConfig']->mediaUploadConstraints();
        $view->with([
            'mediaUploadAccept' => $constraints->accept(),
            'mediaUploadTexts' => admin_upload_texts($constraints),
        ]);
    }
}
