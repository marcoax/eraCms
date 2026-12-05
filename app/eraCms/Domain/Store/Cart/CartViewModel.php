<?php

namespace App\eraCms\Domain\Store\Cart;

use App\eraCms\Domain\Store\Facades\StoreHelper;

class CartViewModel
{
    public $cart;

    public $items;

    public function __construct()
    {
        $this->cart = StoreHelper::getSessionCart();
        $this->items = StoreHelper::getCartItems($this->cart ?: null);
    }

    public function isEmpty()
    {
        return $this->items->isEmpty();
    }
}
