<?php

namespace App\eraCms\Builders;

use App\Models\CartItem;

/**
 * @extends EraCmsBuilder<CartItem>
 */
class CartItemBuilder extends EraCmsBuilder
{
    public function list(): self
    {
        return $this->orderBy('created_at');
    }

    /**
     * Eager load the product graph a cart item needs to be displayed and priced.
     *
     * The product and its price rules are loaded explicitly rather than left to automatic eager
     * loading, so the graph stays intact if that global setting changes.
     * The variant drops its own product relation because the item already
     * carries the same one, shared back by StoreHelper::loadCartItems().
     */
    public function withProductGraph(): self
    {
        return $this->with(['product.price_rules', 'variant' => fn ($query) => $query->without('product')]);
    }
}
