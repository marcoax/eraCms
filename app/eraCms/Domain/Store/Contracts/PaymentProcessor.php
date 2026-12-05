<?php

namespace App\eraCms\Domain\Store\Contracts;

use App\Models\Cart;
use App\Models\Order;

interface PaymentProcessor
{
    public function __construct(Cart $cart);

    /**
     * Create the cart order and clear the session cart; reuse an existing order and reject a changed quoted total.
     */
    public function placeOrder(?float $quotedTotal = null): Order;
}
