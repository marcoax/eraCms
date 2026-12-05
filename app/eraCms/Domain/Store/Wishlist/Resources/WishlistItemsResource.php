<?php

namespace App\eraCms\Domain\Store\Wishlist\Resources;

use App\Models\WishlistItem;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WishlistItem
 */
class WishlistItemsResource extends JsonResource
{
    /**
     * @param  Request  $request
     * @return array|Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [

            'id' => $this->id,
            'wishlist_id' => $this->wishlist_id,
            'product_code' => $this->product_code,
            'product_id' => $this->product?->id,
            'product_variant_id' => $this->product_variant_id,
            'price' => $this->product?->customer_price,
            'quantity' => $this->quantity,
            'description' => $this->description,
            'note' => strip_tags($this->note),
            'label' => $this->product ? $this->display_label : null,
            'product' => $this->product,
            'variant_choice_url' => $this->variantChoiceUrl(),

        ];
    }
}
