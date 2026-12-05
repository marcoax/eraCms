<?php

namespace App\eraCms\Domain\Website\Decorator;

use App\eraCms\Domain\Website\NavigationMenuType;
use App\eraCms\Tools\SettingHelper;

class NavigationMenu
{
    const string DEFAULT_PATH = 'website.partials.navigation.';

    const string MENU_TYPE_SETTING = 'MENU_TYPE';

    public static function resolveView(): string
    {
        return self::DEFAULT_PATH.new self()->type()->value;
    }

    /**
     * The active Navigation Menu Type: an empty or unknown setting falls back to the Default Menu.
     */
    public function type(): NavigationMenuType
    {
        return NavigationMenuType::tryFrom((string) SettingHelper::getOption(self::MENU_TYPE_SETTING))
            ?? NavigationMenuType::Default;
    }
}
