<?php

namespace App\eraCms\Domain\Store\Contracts;

use App\Models\PaymentMethod;

interface PaymentFeeCalculator
{
    public function __construct(PaymentMethod $payment_method);

    /**
     * Calculate the payment fee in store currency; an unset fee is zero and database numeric strings are preserved.
     */
    public function calculateFee(): float|int|string;
}
