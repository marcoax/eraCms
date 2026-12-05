<?php

namespace App\eraCms\Domain\Store\Order\Action;

use App\eraCms\Domain\Store\Cart\StandardCartDuplicator;
use App\Models\Order;

class OrderDuplicateAction
{
    public function __construct(protected Order $order) {}

    /**
     * Copy eligible order items into the session cart and flash skipped items; return false for an empty source cart.
     */
    public function execute(): bool
    {
        $cart = $this->order->cart;
        if ((new StandardCartDuplicator(cart: $cart))->duplicateCart()) {
            return true;
        }

        return false;
    }
}
