<?php

namespace App\eraCms\Domain\Store\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \App\eraCms\Domain\Store;
 *
 * @method static bool hasMinOrderAmount()
 * @method static bool shopHasTax()
 *
 * */
class StoreFeatures extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'StoreFeatures';
    }
}
