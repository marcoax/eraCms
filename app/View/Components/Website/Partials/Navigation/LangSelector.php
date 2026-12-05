<?php

namespace App\View\Components\Website\Partials\Navigation;

use App\eraCms\Tools\SettingHelper;
use App\Models\Article;
use Illuminate\View\Component;
use Illuminate\View\View;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

class LangSelector extends Component
{
    const LANG_SELECTOR_SETTING = 'LANG_SELECTOR_TYPE';

    public function __construct(public ?Article $article = null) {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|string
    {
        if (count(LaravelLocalization::getSupportedLocales()) > 1) {
            return view('components.website.partials.navigation.lang.'.$this->getOption());
        }

        return '';
    }

    public function getOption()
    {
        $langSelectorType = SettingHelper::getOption(self::LANG_SELECTOR_SETTING);

        return ($langSelectorType != '') ? $langSelectorType : 'dropdown';
    }
}
