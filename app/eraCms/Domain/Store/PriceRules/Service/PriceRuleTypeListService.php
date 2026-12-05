<?php

namespace App\eraCms\Domain\Store\PriceRules\Service;

use App\eraCms\Domain\Store\PriceRules\Resources\PriceRulesTypeResource;
use App\Models\PriceRule;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

trait PriceRuleTypeListService
{
    public static function resourceList(): AnonymousResourceCollection
    {
        return PriceRulesTypeResource::collection(self::listed()->whereIn('code', PriceRule::TYPES)->get());
    }
}
