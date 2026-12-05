<?php

namespace App\eraCms\Resources;

use App\eraCms\Domain\Store\PriceRules\Service\PriceRuleReductions;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read string $display_label
 * @property-read string|null $code
 * @property-read float|int|string|null $price
 * @property-read Product|ProductVariant $item
 * @property-read string $image_url
 * @property-read string $image_thumb_url
 *
 * @mixin CartItem
 */
class CartItemResource extends JsonResource
{
    /**
     * @param  PriceRuleReductions  $reductions  the Price Rule reductions of the item's Cart
     */
    public function __construct(CartItem $resource, private readonly PriceRuleReductions $reductions)
    {
        parent::__construct($resource);
    }

    /**
     * @param  Request  $request
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->display_label,
            'code' => $this->code,
            'price' => $this->price,
            'full_price' => $this->item->full_price,
            'quantity' => $this->quantity,
            'reduction_amount' => $this->reductions->forCartItem($this->resource),
            'reduction_label' => $this->reductions->ruleForCartItem($this->resource)?->reduction_label,
            'full_total' => $this->resource->fullTotal(),
            'total' => $this->reductions->lineTotalFor($this->resource),
            'product_id' => $this->product_id,
            'product_variant_id' => $this->product_variant_id,
            'image_url' => $this->image_url,
            'image_thumb_url' => $this->image_thumb_url,
            'product' => new ProductResource($this->product, $this->variant),

        ];
    }
}
