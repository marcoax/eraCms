<?php

namespace App\eraCms\Domain\Store\TaxRules;

use App\eraCms\Domain\Store\Contracts\TaxCalculator;
use App\Models\Cart;

class FlatTax implements TaxCalculator
{
    public function calculate(Cart $cart, float $taxableAmount): float|int
    {
        return ($taxableAmount * config('eraCms.store.vat.percentage')) / 100;
    }
}
