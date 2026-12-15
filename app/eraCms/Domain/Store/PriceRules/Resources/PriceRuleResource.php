<?php

namespace App\eraCms\Domain\Store\PriceRules\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PriceRuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'company_code' => $this->company_code,
            'amount' => $this->amount,
            'label' => $this->price_rule_type->title,
            'from_quantity' => $this->from_quantity,
            'to_quantity' => $this->to_quantity,
            'type' => $this->type,
            'is_active' => (int) $this->is_active,

        ];
    }
}
