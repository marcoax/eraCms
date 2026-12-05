<?php

namespace App\View\Components\Website\Home;

use App\View\Components\Website\Widgets\BaseWidget;
use Illuminate\View\View;

class About extends BaseWidget
{
    /**
     * Omit the About section when its published article is unavailable.
     */
    public function shouldRender(): bool
    {
        return $this->item !== null;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        return view('components.website.home.about');
    }
}
