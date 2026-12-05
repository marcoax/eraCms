<?php

namespace App\View\Components\Website\Widgets;

use App\eraCms\Website\Facades\EraFeatures;
use Illuminate\View\Component;
use Illuminate\View\View;

class FooterContact extends Component
{
    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($item = '') {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): string|View
    {
        if (EraFeatures::hasFooterContact()) {
            return view('components.website.widgets.footer_contact');
        }

        return '';
    }
}
