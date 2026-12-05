<?php

namespace App\eraCms\Resources;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read string $display_label
 * @property-read string $image_url
 * @property-read string $image_thumb_url
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @param  ProductVariant|null  $variant  the variant of the cart line this product is served for, whose order limits win
     */
    public function __construct(Product $resource, private readonly ?ProductVariant $variant = null)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $limits = $this->resource->quantityLimits($this->variant);

        return [
            'id' => $this->id,
            'display_label' => $this->display_label,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'category_id' => $this->category_id,
            'code' => $this->code,
            'ean13' => $this->ean13,
            'upc' => $this->upc,
            'full_price' => $this->full_price,
            'price' => $this->customer_price,
            'is_promo' => $this->is_promo,
            'on_sale' => $this->on_sale,
            'slug' => $this->slug,
            'quantity' => $this->quantity,
            'quantity_step' => $limits['step'],
            'min_quantity' => $limits['min'],
            'max_quantity' => $limits['max'],
            'is_active' => $this->is_active,
            'available_for_order' => $this->available_for_order,
            'available_at' => $this->available_at,
            'image_url' => $this->image_url,
            'image_thumb_url' => $this->image_thumb_url,
            'sort' => $this->sort,
        ];
    }
}
