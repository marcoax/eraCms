<?php

namespace App\eraCms\Domain\Store\Order;

class PaymentDecorator
{
    public function __construct(public $payment)
    {
        $this->payment = ($payment->is_paid)
            ? $payment->payment_method->title.' - '.__('store.payment.paid')
            : $payment->payment_method->title.' - '.__('store.payment.unpaid');
    }
}
