<?php

namespace App\eraCms\Domain\Store\Contracts;

use App\Models\Cart;

interface DiscountCalculator
{
    public function __construct(Cart $cart);

    /**
     * Calculate the coupon discount in store currency; an absent or inapplicable coupon yields zero.
     */
    public function calculateDiscount(): float;
}
