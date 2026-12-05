<?php

namespace App\eraCms\Domain\SocialAccount\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class LoginComponent extends Component
{
    public string $label;

    public function __construct(string $label)
    {
        $this->label = $label;
    }

    /**
     * @return View|string
     */
    public function render()
    {
        return view('eracms_social::login');
    }
}
