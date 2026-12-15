<?php

namespace App\eraCms\Domain\Store\Shipping\Resources;

use App\Models\Cart;
use App\Models\ShipmentMethod;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ShipmentMethod
 */
class ShippingMethodResource extends JsonResource
{
    public function __construct(ShipmentMethod $resource, private Cart $cart)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rate = $this->cart->shippingRateFor($this->resource);

        return [
            'id' => $this->id,
            'cart_label' => $this->choiceLabel($rate),
            'unavailable' => $rate?->refusal,
            'hasNotes' => $this->has_notes,
            'is_active' => (int) $this->is_active,
        ];
    }
}
