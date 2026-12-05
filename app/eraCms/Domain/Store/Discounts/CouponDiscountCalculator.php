<?php

namespace App\eraCms\Domain\Store\Discounts;

use App\eraCms\Domain\Store\Contracts\DiscountCalculator;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\Cart;
use App\Models\Discount;

class CouponDiscountCalculator implements DiscountCalculator
{
    protected ?Discount $discount;

    public function __construct(private Cart $cart) {}

    /**
     * Calculate the coupon discount in store currency; an absent or inapplicable coupon yields zero.
     */
    public function calculateDiscount(): float
    {
        return $this->getDiscount();
    }

    protected function getDiscount(): float
    {
        if (blank($this->cart->discount_code)) {
            return 0;
        }

        $this->discount = Discount::getByCode($this->cart->discount_code)->first();
        if (optional($this->discount)->checkDiscount()) {
            return $this->calculateAmount();
        }

        return 0;
    }

    protected function calculateAmount(): ?float
    {
        if ($this->discount->type === Discount::AMOUNT) {
            return $this->discountAmount();
        }
        if ($this->discount->type === Discount::PERCENT) {
            return $this->discountPercent();
        }

        return null;
    }

    /**
     * @return mixed
     */
    protected function discountAmount()
    {
        return $this->discount->amount;
    }

    protected function discountPercent(): float
    {
        if ($this->discount->amount) {
            $discount_ratio = $this->discount->amount / 100;
            $products_total = StoreHelper::getCartTotal($this->cart);

            return $products_total * $discount_ratio;
        }

        return 0;
    }
}
