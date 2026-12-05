<?php

namespace App\eraCms\Domain\Store\Cart;

use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\CartItem;

trait CartStepTrait
{
    /**
     * The requirements of $step this Cart does not meet yet, in step order.
     *
     * @return list<CheckoutBlocker>
     */
    public function checkoutBlockers(CheckoutStep $step): array
    {
        return array_values(array_filter(
            $step->requirements(),
            fn (CheckoutBlocker $blocker): bool => $this->isBlockedBy($blocker),
        ));
    }

    /**
     * The first requirement of $step this Cart does not meet, or null when it may enter it.
     */
    public function firstCheckoutBlocker(CheckoutStep $step): ?CheckoutBlocker
    {
        foreach ($step->requirements() as $blocker) {
            if ($this->isBlockedBy($blocker)) {
                return $blocker;
            }
        }

        return null;
    }

    private function isBlockedBy(CheckoutBlocker $blocker): bool
    {
        return match ($blocker) {
            CheckoutBlocker::EmptyCart => $this->isEmpty(),
            CheckoutBlocker::QuantityOutOfLimits => $this->cart_items->contains(fn (CartItem $item): bool => $item->limitQuantity($item->quantity) !== $item->quantity),
            CheckoutBlocker::MissingAddress => ! $this->shipping_address_id,
            CheckoutBlocker::MissingShippingMethod => StoreHelper::isShippingEnabled() && ! $this->shipping_method_id,
            CheckoutBlocker::ShippingUnavailable => $this->shipping_address_id && $this->quote()->shippingRefusal !== null,
            CheckoutBlocker::MissingPaymentMethod => ! $this->payment_method_id,
            CheckoutBlocker::BelowMinimumOrder => ! $this->isPlaceable,
        };
    }

    public function getLastSegment(): string
    {
        return collect(request()->segments())->last();
    }

    public function displayShippingCost(): bool
    {
        if (! StoreHelper::isShippingEnabled()) {
            return false;
        }

        return $this->getLastSegment() === CheckoutStep::Summary->segment();
    }
}
