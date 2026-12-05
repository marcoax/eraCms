<?php

namespace App\eraCms\Domain\Store\PriceRules\Action;

use App\Models\PriceRule;

class CreatePriceRuleAction
{
    public function __construct(protected array $data) {}

    public function execute()
    {
        return PriceRule::create($this->data);
    }
}
