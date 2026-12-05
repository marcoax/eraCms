<?php

namespace App\eraCms\Domain\Product\Resources;

use App\eraCms\Domain\Store\Features as StoreFeatures;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Product;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @param  Request  $request
     */
    public function toArray($request): array|\JsonSerializable|Arrayable
    {
        $limits = $this->quantityLimits();
        $showPrices = StoreFeatures::showPrice();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'category_id' => $this->category_id,
            'category' => $this->category?->title,
            'code' => $this->code,
            'has_variants' => $this->whenExistsLoaded('variants'),
            'sort' => $this->sort,
            'price' => $showPrices ? StoreHelper::formatPrice($this->customer_price) : null,
            'is_active' => $this->is_active,
            'image_url' => $this->image_url,
            'image_thumb' => $this->image_thumb,
            'suggest_label' => $this->suggestLabel(),
            'suggest_url' => $this->getPermalink(),
            'min' => $limits['min'],
            'max' => $limits['max'],
            'step' => $limits['step'],
            'on_sale' => $this->on_sale,
            'price_rule_badge' => $showPrices ? $this->priceRuleBadge() : null,
            'replaced_code' => $this->replaced_code,
        ];
    }
}
