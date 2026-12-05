<?php

namespace App\eraCms\Domain\Store\Contracts;

use App\eraCms\Domain\Store\Shipping\ShippingRateResult;
use App\Models\Cart;
use App\Models\ShipmentMethod;

/**
 * A shipping module: prices a Cart for one shipping method, which may not be the Cart's selected one.
 * Read the method's settings from `$method` (its `options`), never from `$cart->shipping_method`, and leave the Cart unchanged.
 * Credentials come from server configuration, never from the method's options.
 */
interface ShippingRate
{
    /**
     * Quote shipping in store currency for the supplied method; refusal leaves the amount unknown and the cart unchanged.
     */
    public function rate(Cart $cart, ShipmentMethod $method): ShippingRateResult;

    /**
     * The options a method using this module may store, with their validation rules. The admin rejects any other
     * option, so a module never declares a credential.
     *
     * @return array<string, mixed> option name => Laravel validation rules
     */
    public function optionRules(): array;
}
