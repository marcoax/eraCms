<?php

namespace App\eraCms\Domain\Store\PriceRules;

use App\Models\PriceRule;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasPriceRules
{
    /**
     * @return HasMany<PriceRule, $this>
     */
    public function price_rules(): HasMany
    {
        return $this->hasMany(PriceRule::class, 'code', 'code');
    }
}
