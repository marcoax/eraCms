<?php

namespace App\eraCms\Domain\SocialAccount\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ItemsComponent extends Component
{
    public function __construct() {}

    /**
     * @return View|string
     */
    public function render()
    {
        return view('eracms_social::items');
    }
}
