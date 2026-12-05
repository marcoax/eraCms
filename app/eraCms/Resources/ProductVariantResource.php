<?php

namespace App\eraCms\Resources;

use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read string $label
 * @property-read string $combination_path
 * @property-read string $image_url
 *
 * @mixin ProductVariant
 */
class ProductVariantResource extends JsonResource
{
    /**
     * @param  Request  $request
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'combination' => $this->label,
            'combination_path' => $this->combination_path,
            'product_id' => $this->id,
            'code' => $this->code,
            'ean13' => $this->ean13,
            'upc' => $this->upc,
            'quantity' => $this->quantity,
            'quantity_step' => $this->quantity_step,
            'min_quantity' => $this->min_quantity,
            'max_quantity' => $this->max_quantity,
            'price' => $this->price,
            'is_default' => $this->is_default,
            'is_active' => $this->is_active,
            'available_for_order' => $this->available_for_order,
            // `isoDate()` would need a `@mixin ProductVariant`, and that makes
            // Larastan flag every accessor the model declares inside a trait.
            'available_at' => $this->available_at?->toDateString(),
            'image_url' => $this->image_url,
            'sort' => $this->sort,
        ];
    }
}
