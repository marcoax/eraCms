<?php

namespace App\eraCms\Domain\Store\PriceRules\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PriceRulesTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->code,
            'code' => $this->code,
            'title' => $this->title,
            'label' => $this->title,
            'sort' => $this->sort,

        ];
    }
}
