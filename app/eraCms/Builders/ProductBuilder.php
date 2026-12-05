<?php

namespace App\eraCms\Builders;

use App\eraCms\Domain\Website\Capability;
use App\Models\Product;

/**
 * @extends EraCmsBuilder<Product>
 */
class ProductBuilder extends EraCmsBuilder
{
    public function visibleOnWebsite(): static
    {
        return $this->filterUncodedProducts(Capability::Store->enabled());
    }

    /**
     * Store APIs follow the configured switch independently of the website's reserved area.
     */
    public function visibleForStore(): static
    {
        return $this->filterUncodedProducts(Capability::Store->configured());
    }

    private function filterUncodedProducts(bool $storeEnabled): static
    {
        return $storeEnabled ? $this->whereNotNull('products.code') : $this;
    }

    public function active_products()
    {
        return $this->where('products.is_active', 1);
    }
}
