<?php

namespace App\eraCms\Domain\Store\Order\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'created_at' => $this->created_at->format('Y-m-d'),
            'reference' => $this->reference,
            'token' => $this->token,
            'from' => $this->user?->fullName,
            'company' => $this->user?->company,
            'email' => $this->user?->email,
            'shipping_address' => $this->shipping_formatted_address,
            'billing_formatted_address' => $this->billing_formatted_address,
            'shipping_method' => $this->shipping_method,
            'payment_label' => $this->payment_label,
            'products_cost' => $this->products_cost,
            'total_cost' => $this->total_cost,
            'note' => $this->note,
            'payment' => $this->payment,
            'products_display' => $this->products_display,
            'detail_url' => $this->getPermalink(),
            'coupon_display' => $this->discount_code,
        ];
    }
}
