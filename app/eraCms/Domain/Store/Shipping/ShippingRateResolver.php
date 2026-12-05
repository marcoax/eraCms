<?php

namespace App\eraCms\Domain\Store\Shipping;

use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\Cart;
use App\Models\ShipmentMethod;
use Throwable;

class ShippingRateResolver
{
    /** @var array<string, ShippingRateResult> */
    private array $rates = [];

    public function __construct(private ShippingModuleRegistry $modules) {}

    /**
     * Prices the Cart for the given method with the method's module, whether or not it is the Cart's selected method.
     */
    public function rate(Cart $cart, ShipmentMethod $method): ?ShippingRateResult
    {
        if (! StoreHelper::isShippingEnabled()) {
            return null;
        }

        $key = hash('sha256', serialize([
            $cart->id,
            $cart->shipping_address_id,
            $cart->discount_code,
            $method->getKey(),
            $method->getAttributes(),
            $cart->shipping_address?->getAttributes(),
            StoreHelper::loadCartItems($cart)->map->getAttributes()->all(),
            $cart->discountedProducts(),
        ]));

        return $this->rates[$key] ??= $this->moduleRate($cart, $method);
    }

    /**
     * A module that is not registered or fails leaves the method unavailable: no other tariff stands in, and the
     * customer reads a generic reason, never the failure's details.
     */
    private function moduleRate(Cart $cart, ShipmentMethod $method): ShippingRateResult
    {
        try {
            $module = $this->modules->module($method->module);
            if ($module) {
                return $module->rate($cart, $method);
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return ShippingRateResult::refused(__('store.shipping.unavailable'));
    }
}
