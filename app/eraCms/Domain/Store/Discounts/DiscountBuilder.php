<?php

namespace App\eraCms\Domain\Store\Discounts;

use App\eraCms\Builders\EraCmsBuilder;

class DiscountBuilder extends EraCmsBuilder
{
    public function getByCode($code): EraCmsBuilder
    {
        return $this->active()->where('code', strtoupper($code));
    }
}
