<?php

namespace App\eraCms\Domain\Store\Contracts;

use App\Models\Cart;

interface TaxCalculator
{
    /**
     * @return float|int|null null when the tax cannot be known yet
     */
    public function calculate(Cart $cart, float $taxableAmount): float|int|null;
}
