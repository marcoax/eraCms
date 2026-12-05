<?php

namespace App\eraCms\Admin\Facades;

use Illuminate\Support\Facades\Facade;

class AdminDecorator extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'AdminDecorator';
    }
}
