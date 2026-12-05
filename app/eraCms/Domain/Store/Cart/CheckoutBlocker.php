<?php

namespace App\eraCms\Domain\Store\Cart;

use App\Models\Cart;

/**
 * A requirement a Cart does not yet meet for a checkout step. The first
 * blocker decides where the customer is sent back and what they are told.
 */
enum CheckoutBlocker
{
    case EmptyCart;
    /** A line holds a quantity its order limits no longer allow, e.g. saved before a limit was lowered. */
    case QuantityOutOfLimits;
    case MissingAddress;
    case MissingShippingMethod;
    case ShippingUnavailable;
    case MissingPaymentMethod;
    case BelowMinimumOrder;

    public function redirectPath(): string
    {
        return match ($this) {
            self::EmptyCart, self::QuantityOutOfLimits, self::BelowMinimumOrder => '/cart',
            self::MissingAddress => '/cart/'.CheckoutStep::Address->segment(),
            self::MissingShippingMethod, self::ShippingUnavailable, self::MissingPaymentMethod => '/cart/'.CheckoutStep::Payment->segment(),
        };
    }

    /**
     * What the customer is told. $cart is null only when there is no Cart at all,
     * which counts as an empty one.
     */
    public function message(?Cart $cart): string
    {
        return match ($this) {
            self::EmptyCart => __('store.alerts.cart_empty'),
            self::QuantityOutOfLimits => __('store.alerts.quantity_out_of_limits'),
            self::MissingAddress => __('store.alerts.shipping_address_missing'),
            self::MissingShippingMethod => __('store.alerts.shipping_method_missing'),
            self::ShippingUnavailable => __('store.alerts.shipping_method_unavailable', ['ERROR' => $cart?->quote()->shippingRefusal]),
            self::MissingPaymentMethod => __('store.alerts.payment_method_missing'),
            self::BelowMinimumOrder => __('store.alerts.below_minimum_order', ['MINIMUM' => $cart?->minimumOrderAmount()]),
        };
    }
}
