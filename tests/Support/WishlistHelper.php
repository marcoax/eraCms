<?php

namespace Tests\Support;

use App\eraCms\Domain\Store\Wishlist\Action\AddItemToWishlist;

trait WishlistHelper
{
    /**
     * Helper method to add product to cart.
     *
     * @return void
     */
    private function addProductWishlist($user)
    {
        $product = $this->createProduct(['price' => 20]);

        return (new AddItemToWishlist($user))->execute(['product_code' => $product->code, 'quantity' => 2]);
    }
}
