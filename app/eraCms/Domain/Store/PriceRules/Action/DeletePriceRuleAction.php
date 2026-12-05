<?php

namespace App\eraCms\Domain\Store\PriceRules\Action;

use App\Models\PriceRule;

class DeletePriceRuleAction
{
    public function execute(int $item_id): bool
    {
        $item = PriceRule::find($item_id);
        if ($item) {
            return $item->delete();
        }

        return false;
    }
}
