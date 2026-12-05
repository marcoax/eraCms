<?php

namespace App\View\Components\Website\Partials\Navigation;

use App\eraCms\Tools\SettingHelper;
use Illuminate\View\Component;
use Illuminate\View\View;

class AuthBar extends Component
{
    const AUTH_SELECTOR_SETTING = 'AUTH_SELECTOR_TYPE';

    public function __construct() {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|string
    {
        return view('components.website.partials.navigation.auth.'.$this->getOption());
    }

    public function getOption()
    {
        $langSelectorType = SettingHelper::getOption(self::AUTH_SELECTOR_SETTING);

        return ($langSelectorType != '') ? $langSelectorType : 'plain';
    }
}
