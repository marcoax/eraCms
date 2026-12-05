<?php

namespace App\eraCms\Domain\Store\PriceRules;

use App\Models\PriceRule;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Number;

trait PriceRulePresenter
{
    public function label(): Attribute
    {
        return new Attribute(
            get: fn ($value, $attributes) => $this->price_rule_type?->title
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function reductionLabel(): Attribute
    {
        return new Attribute(
            get: fn ($value, array $attributes): string => $attributes['type'] === PriceRule::THREE_FOR_TWO
                ? __('price_rules.three_for_two')
                : '−'.Number::percentage((float) $attributes['amount'], maxPrecision: 1, locale: app()->getLocale()),
        );
    }

    public function tierLabel(): string
    {
        $replace = [
            'from' => $this->from_quantity,
            'to' => $this->to_quantity,
            'reduction' => $this->reduction_label,
        ];

        return $this->to_quantity === null
            ? __('price_rules.tier_from', $replace)
            : __('price_rules.tier_range', $replace);
    }
}
