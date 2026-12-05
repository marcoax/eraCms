<?php

namespace App\eraCms\Domain\Store\View\Components;

use App\Models\PaymentMethod;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PaymentMethodComponent extends CartBaseStepComponent
{
    public function render(): View
    {
        return view('eracms_store::cart.payment_method');
    }

    public function payment_methods(): Collection
    {
        return PaymentMethod::listed()->get();
    }
}
