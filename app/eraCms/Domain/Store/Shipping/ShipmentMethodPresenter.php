<?php

namespace App\eraCms\Domain\Store\Shipping;

use App\eraCms\Domain\Store\Facades\StoreHelper;

trait ShipmentMethodPresenter
{
    public function shippingAmount(float $discountedProducts): float
    {
        if ($this->fee == 0 || ($this->free_shipping_from > 0 && $discountedProducts >= $this->free_shipping_from)) {
            return 0.0;
        }

        return round((float) $this->fee, 2);
    }

    /**
     * The label on the shipping choice, priced by the method's Shipping Rate for the Cart.
     * Without an amount, as when the method is unavailable, it is only the title: a missing cost never reads as free.
     * The rate's note, if any, follows in parentheses.
     */
    public function choiceLabel(?ShippingRateResult $rate): string
    {
        if ($rate?->amount === null) {
            return $this->title;
        }

        $label = $this->title.' - '.($rate->amount === 0.0 ? __('store.shipping.free') : StoreHelper::formatPrice($rate->amount));

        return $rate->note === null ? $label : $label.' ('.$rate->note.')';
    }
}
