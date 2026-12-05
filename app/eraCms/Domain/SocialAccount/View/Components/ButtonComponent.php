<?php

namespace App\eraCms\Domain\SocialAccount\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ButtonComponent extends Component
{
    public function __construct(public string $provider, public ?string $redirectTo = '') {}

    /**
     * @return View|string
     */
    public function render()
    {
        return view('eracms_social::button');
    }

    public function getUrl()
    {
        $url = url('/social_auth/'.$this->provider);
        if ($this->redirectTo) {
            $url .= '?redirectTo='.$this->redirectTo;
        }

        return $url;
    }

    public function getLabel(): string
    {
        return $this->provider;
    }
}
