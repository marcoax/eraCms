<?php

namespace App\eraCms\Domain\Store\Cart;

use LogicException;

/**
 * A checkout step and the requirements a Cart must meet to enter it.
 * Placing the Order needs every requirement.
 */
enum CheckoutStep
{
    case Address;
    case Payment;
    case Summary;
    case Placement;

    /**
     * The URL segment under /cart. Placement is an action, not a page.
     */
    public function segment(): string
    {
        return match ($this) {
            self::Address => 'address',
            self::Payment => 'payment',
            self::Summary => 'resume',
            self::Placement => throw new LogicException('Placement has no URL segment.'),
        };
    }

    /**
     * @return list<CheckoutBlocker>
     */
    public function requirements(): array
    {
        return match ($this) {
            self::Address => [CheckoutBlocker::EmptyCart],
            self::Payment => [CheckoutBlocker::EmptyCart, CheckoutBlocker::MissingAddress],
            self::Summary => [
                CheckoutBlocker::EmptyCart,
                CheckoutBlocker::QuantityOutOfLimits,
                CheckoutBlocker::MissingAddress,
                CheckoutBlocker::MissingShippingMethod,
                CheckoutBlocker::ShippingUnavailable,
                CheckoutBlocker::MissingPaymentMethod,
            ],
            self::Placement => [...self::Summary->requirements(), CheckoutBlocker::BelowMinimumOrder],
        };
    }
}
