<?php

namespace App\eraCms\Domain\Store\Wishlist;

use App\Models\Product;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait WishlistItemPresenter
{
    public function note(): Attribute
    {
        return new Attribute(
            get: fn ($value, $attributes) => strip_tags($value)
        );
    }

    /**
     * The product page, where a variant can be chosen, for an entry saved without one whose product has
     * variants: the cart takes such a product only with a variant. Null when the entry goes to
     * the cart as it is.
     */
    public function variantChoiceUrl(): ?string
    {
        $product = $this->product;
        if ($this->product_variant_id !== null || ! $product instanceof Product || ! $product->hasVariants()) {
            return null;
        }

        return $product->getPermalink();
    }
}
