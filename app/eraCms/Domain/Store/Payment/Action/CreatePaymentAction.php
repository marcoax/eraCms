<?php

namespace App\eraCms\Domain\Store\Payment\Action;

use App\Models\Payment;

class CreatePaymentAction
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle($order_id, $payment_method_id, array $attributes = [])
    {
        $payment = Payment::create([
            'order_id' => $order_id,
            'payment_method_id' => $payment_method_id,
            ...$attributes,
        ]);

        return ($payment) ?: false;
    }
}
