<?php

namespace App\View\Composers;

use Illuminate\View\View;

class ComingSoonComposer
{
    public function compose(View $view): void
    {
        $imagePath = config('eraCms.admin.path.assets').'website/images/';

        $view->with([
            'backgroundUrl' => asset($imagePath.'coming_soon.jpg'),
            'logoUrl' => asset($imagePath.'logo.png'),
            'siteName' => config('eraCms.website.option.app.name'),
            'legalName' => config('eraCms.website.option.app.legal'),
        ]);
    }
}
