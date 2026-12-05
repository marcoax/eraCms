<?php

namespace App\eraCms\Domain\Store\View\Components;

use App\Models\PaymentMethod;
use Illuminate\View\View;

class PaymentFeeComponent extends CartBaseStepComponent
{
    public $payment_method;

    public function __construct(PaymentMethod $paymentMethod)
    {
        $this->payment_method = $paymentMethod;
    }

    public function render(): View
    {
        return view('eracms_store::cart.payment_fee');
    }
}
