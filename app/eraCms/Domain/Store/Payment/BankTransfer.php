<?php

namespace App\eraCms\Domain\Store\Payment;

use App\eraCms\Domain\Store\Contracts\PaymentProcessor;
use App\eraCms\Domain\Store\Order\Action\CreateOrderAction;
use App\Models\Cart;
use App\Models\Order;

class BankTransfer implements PaymentProcessor
{
    private Cart $cart;

    public function __construct(Cart $cart)
    {
        $this->cart = $cart;
    }

    /**
     * Create the cart order and clear the session cart; reuse an existing order and reject a changed quoted total.
     */
    public function placeOrder(?float $quotedTotal = null): Order
    {
        return new CreateOrderAction($this->cart)->execute(payment: [], quotedTotal: $quotedTotal);
    }
}
