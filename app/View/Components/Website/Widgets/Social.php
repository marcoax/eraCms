<?php

namespace App\View\Components\Website\Widgets;

use App\Models\Social as SocialModel;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Social extends Component
{
    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('components.website.widgets.social', ['socials' => SocialModel::getSocialList()]);
    }
}
