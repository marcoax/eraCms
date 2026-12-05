<?php

namespace App\eraCms\Domain\Store\TaxRules;

use App\eraCms\Domain\Store\Contracts\TaxCalculator;
use App\eraCms\Domain\Store\Support\TaxHelper;
use App\Models\Cart;

class TaxByCountry implements TaxCalculator
{
    /**
     * Unknown (null) until the cart has an address to take the country from.
     */
    public function calculate(Cart $cart, float $taxableAmount): float|int|null
    {
        $billing_address = $this->getBillingAddress($cart);
        if ($billing_address === null) {
            return null;
        }

        return TaxHelper::getVat($taxableAmount, $billing_address->country->vat);
    }

    private function getBillingAddress(Cart $cart)
    {
        return ($cart->hasBillingAddress())
            ? $cart->billing_address
            : $cart->shipping_address;
    }
}
