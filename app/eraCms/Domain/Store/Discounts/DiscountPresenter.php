<?php

namespace App\eraCms\Domain\Store\Discounts;

trait DiscountPresenter
{
    public function getLabelAttribute(): string
    {
        return $this->amount.''.$this->getSign();
    }

    public function getSign(): string
    {
        return ($this->type == self::AMOUNT) ? '€' : '%';
    }
}
