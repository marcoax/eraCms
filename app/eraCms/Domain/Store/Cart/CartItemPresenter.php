<?php

namespace App\eraCms\Domain\Store\Cart;

/**
 * How a Cart line shows its totals. The discounted total depends on the whole Cart,
 * so it comes from PriceRuleReductions::lineTotalFor().
 */
trait CartItemPresenter
{
    public function fullTotal(): float
    {
        return round($this->price * $this->quantity, 2);
    }

    /**
     * The order limits of this line, variant included.
     *
     * @return array{min: int, max: int, step: int}
     */
    public function quantityLimits(): array
    {
        return $this->product->quantityLimits($this->variant);
    }

    /**
     * The quantity corrected to this line's order limits, variant included.
     */
    public function limitQuantity(int $quantity): int
    {
        return $this->product->limitQuantity($quantity, $this->variant);
    }
}
