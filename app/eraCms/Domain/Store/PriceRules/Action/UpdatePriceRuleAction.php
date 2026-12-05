<?php

namespace App\eraCms\Domain\Store\PriceRules\Action;

use App\Models\PriceRule;

class UpdatePriceRuleAction
{
    public function __construct(protected int $item_id, protected array $data) {}

    public function execute()
    {
        $item = PriceRule::findOrFail($this->item_id);
        $item->update($this->data);

        return $item->refresh();
    }
}
