<?php

namespace App\eraCms\Domain\Store\View\Components;

use App\eraCms\Domain\Store\Shipping\Resources\ShippingMethodResource;
use App\Models\ShipmentMethod;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ShippingMethodComponent extends CartBaseStepComponent
{
    public $cart;

    public function __construct($cart)
    {
        $this->cart = $cart;
    }

    public function render(): View
    {
        return view('eracms_store::cart.shipping_method');
    }

    /**
     * The listed methods, each priced by its module for the Cart without changing the Cart's selected method.
     *
     * @return Collection<int, ShippingMethodResource>
     */
    public function shipping_methods(): Collection
    {
        /** @var Collection<int, ShipmentMethod> $methods */
        $methods = ShipmentMethod::listed()->get();

        return $methods->map(fn (ShipmentMethod $method): ShippingMethodResource => new ShippingMethodResource($method, $this->cart));
    }
}
