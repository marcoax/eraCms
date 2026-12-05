<?php

namespace App\eraCms\Resources;

use App\eraCms\Domain\Store\StoreHelper;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * JSON:API contract for the variants of a product on the User API, served
 * only as the `variants` include of `ProductsResource`, as a leaf (R15).
 *
 * The admin keeps its own plain `ProductVariantResource`; the plural name follows
 * `ProductsResource` and says which surface this one serves.
 *
 * No `product_id`: the product is the parent document (R12). The variant's
 * Attributes are embedded as `variant_attributes` instead of a second-level include,
 * a deviation declared in section 9 of the conventions.
 *
 * `image` is null when the file is missing, as the website's `image_url` treats it:
 * a stale filename must not turn into the placeholder (R37).
 *
 * @property-read string $combination_path
 * @property-read string $display_label
 *
 * @mixin ProductVariant
 */
class ProductVariantsResource extends JsonApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toAttributes(Request $request): array
    {
        $limits = $this->product->quantityLimits($this->resource);

        return [
            'code' => $this->code,
            'ean13' => $this->ean13,
            'upc' => $this->upc,
            'quantity' => $this->quantity,
            'is_default' => (bool) $this->is_default,
            'is_active' => (bool) $this->is_active,
            'available_for_order' => (bool) $this->available_for_order,
            'available_at' => $this->isoDate('available_at'),
            'sort' => $this->sort,
            'combination_path' => $this->combination_path,
            'combination_label' => $this->getCombinationLabel(app()->getLocale()),
            'display_label' => $this->display_label,
            'min' => $limits['min'],
            'max' => $limits['max'],
            'step' => $limits['step'],
            'image' => $this->hasImageFile() ? $this->getImageUrl() : null,
            'price' => StoreHelper::formatPrice($this->customer_price),
            'is_orderable' => $this->isOrderable(),
            'variant_attributes' => $this->combinations
                ->sortBy('group.sort')
                ->map(fn (ProductAttribute $attribute): array => [
                    'id' => $attribute->id,
                    'name' => $attribute->name,
                    'color' => $attribute->color,
                    'sort' => $attribute->sort,
                    'group' => [
                        'id' => $attribute->group->id,
                        'label' => $attribute->group->name,
                        'type' => $attribute->group->type?->code,
                        'sort' => $attribute->group->sort,
                    ],
                ])
                ->values()
                ->all(),
        ];
    }
}
