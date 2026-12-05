<?php

namespace App\eraCms\Domain\Product\Facades;

use Illuminate\Support\Facades\Facade;

class ProductManager extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'ProductManager';
    }
}
