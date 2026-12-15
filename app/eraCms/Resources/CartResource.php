<?php

namespace App\eraCms\Resources;

use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read bool $isPlaceable
 *
 * @mixin Cart
 */
class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $quote = $this->quote();

        return [
            'id' => $this->id,
            'billing_address_id' => $this->billing_address_id,
            'shipping_address_id' => $this->shipping_address_id,
            'discount_code' => $this->discount_code,
            'discount_label' => $this->discount_label,
            'discount_is_valid' => $this->discount_is_valid,
            'status' => $this->status,
            'payment_method_id' => $this->payment_method_id,
            'shipping_method_id' => $this->shipping_method_id,
            'quote' => [
                'products' => $quote->products,
                'discount' => $quote->discount,
                'shipping' => $quote->shipping,
                'payment_fee' => $quote->paymentFee,
                'tax' => $quote->tax,
                'total' => $quote->total,
            ],
            'order_is_placeable' => $this->isPlaceable,
            'cart_items' => StoreHelper::getCartItems($this->resource)->values(),
        ];
    }
}
