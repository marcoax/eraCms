<?php

namespace App\eraCms\Domain\Product\Facades;

use Illuminate\Support\Facades\Facade;

class ProductVariantManager extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'ProductVariantManager';
    }
}
