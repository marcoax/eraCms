<?php

namespace App\eraCms\Domain\Store\Contracts;

use App\Models\Cart;

interface CartDuplicator
{
    public function __construct(Cart $cart);

    /**
     * Duplicate eligible cart items into the session cart; return false for an empty source cart and flash skipped items.
     */
    public function duplicateCart(): bool;
}
