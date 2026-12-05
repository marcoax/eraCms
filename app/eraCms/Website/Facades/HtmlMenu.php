<?php

namespace App\eraCms\Website\Facades;

use Illuminate\Support\Facades\Facade;

class HtmlMenu extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'HtmlMenu';
    }
}
