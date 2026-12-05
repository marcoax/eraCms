<?php

namespace App\View\Components\Website\Partials;

use Illuminate\Contracts\View\View;

/**
 * Generic page body in two columns: text on the left, media and documents on the right.
 */
class PageArticle extends PageContent
{
    public function render(): View
    {
        return view('components.website.partials.page-article');
    }
}
