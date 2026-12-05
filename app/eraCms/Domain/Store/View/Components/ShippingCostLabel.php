<?php

namespace App\eraCms\Domain\Store\View\Components;

use Illuminate\View\View;

class ShippingCostLabel extends CartBaseStepComponent
{
    public $amount;

    public function __construct($amount)
    {
        $this->amount = $amount;
    }

    public function render(): View
    {
        return view('eracms_store::partials.shipping_cost');
    }
}
