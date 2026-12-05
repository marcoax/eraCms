<?php

namespace App\eraCms\Domain\Store\Payment;

use App\eraCms\Domain\Store\Contracts\PaymentFeeCalculator;
use App\Models\PaymentMethod;

class StandardPaymentFeeCalculator implements PaymentFeeCalculator
{
    private PaymentMethod $payment_method;

    public function __construct(PaymentMethod $payment_method)
    {
        $this->payment_method = $payment_method;
    }

    /**
     * Calculate the payment fee in store currency; an unset fee is zero and database numeric strings are preserved.
     */
    public function calculateFee(): float|int|string
    {
        return $this->calculateAmount();
    }

    protected function calculateAmount()
    {
        return optional($this->payment_method)->fee ?? 0;
    }
}
