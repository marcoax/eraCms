<?php

namespace App\eraCms\Domain\Store\Cart\Action;

use App\Models\Cart;

class ResetCartAction
{
    public function __construct(public Cart $cart) {}

    public function execute(): bool
    {
        return $this->cart->cart_items()->delete();
    }
}
