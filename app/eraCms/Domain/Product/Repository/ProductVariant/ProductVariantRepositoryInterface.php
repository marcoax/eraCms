<?php

namespace App\eraCms\Domain\Product\Repository\ProductVariant;

use App\Models\ProductVariant;
use Illuminate\Support\Collection;

interface ProductVariantRepositoryInterface
{
    public function find($id): ProductVariant;

    public function createFromProduct($product): ProductVariant;

    public function getAttributeListForProduct(int $productId, string $locale, array $attributeIds = []): Collection;

    public function findProductVariantByAttribute(int $productId, array $attributesIds);
}
