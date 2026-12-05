<?php

namespace App\eraCms\Domain\Store\View\Components;

use App\Models\ShipmentMethod;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ShippingCostComponent extends CartBaseStepComponent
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

    public function shipping_methods(): Collection
    {
        return ShipmentMethod::listed()->get();
    }
}
