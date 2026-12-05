<?php

namespace App\eraCms\Website\Facades;

use Illuminate\Support\Facades\Facade;

class NavigationMenu extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \App\eraCms\Domain\Website\Decorator\NavigationMenu::class;
    }
}
