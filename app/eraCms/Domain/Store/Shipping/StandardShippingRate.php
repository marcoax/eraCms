<?php

namespace App\eraCms\Domain\Store\Shipping;

use App\eraCms\Domain\Store\Contracts\ShippingRate;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\Cart;
use App\Models\ShipmentMethod;

class StandardShippingRate implements ShippingRate
{
    /**
     * While the Cart still pays shipping, a free shipping threshold is noted, so the customer knows how much more to buy.
     */
    public function rate(Cart $cart, ShipmentMethod $method): ShippingRateResult
    {
        $amount = $method->shippingAmount($cart->discountedProducts());
        $note = $amount > 0 && $method->free_shipping_from > 0
            ? __('store.shipping.free_from', ['amount' => StoreHelper::formatPrice($method->free_shipping_from)])
            : null;

        return ShippingRateResult::available($amount, $note);
    }

    public function optionRules(): array
    {
        return [];
    }
}
