<?php

namespace App\eraCms\Domain\Product\Facades;

use Illuminate\Support\Facades\Facade;

class ProductCombinationGenerator extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'ProductCombinationGenerator';
    }
}
