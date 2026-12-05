<?php

namespace App\eraCms\Domain\Store\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \App\eraCms\Domain\Store\StoreHelper;
 */
class StoreHelper extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'StoreHelper';
    }
}
