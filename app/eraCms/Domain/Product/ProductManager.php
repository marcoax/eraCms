<?php

namespace App\eraCms\Domain\Product;

use App\eraCms\Domain\Product\Facades\ProductVariantManager;
use App\eraCms\Resources\ProductResource;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ProductManager
{
    private ?Product $product = null;

    public function getDetailedProductInformation(bool $forStorefront = false): array
    {
        if (is_null($this->product)) {
            throw new \RuntimeException('Error, unable to get the detailed information for the product. Call ProductManager::for($product) first.');
        }

        $productDetails = $this->getProductInformation();
        $productDetails['combinations'] = $this->getCombinations(forStorefront: $forStorefront);

        return $productDetails;
    }

    public function getProductInformation(): array
    {
        if (is_null($this->product)) {
            throw new \RuntimeException('Error, unable to get the detailed information for the product. Call ProductManager::for($product) first.');
        }

        return (new ProductResource($this->product))->resolve();
    }

    /**
     * Validate ownership for the whole batch before writing any variant, so an
     * unknown or foreign id leaves all variants untouched.
     *
     * @param  array<int|string,array<string,mixed>>  $productVariants  the submitted values keyed by variant id
     *
     * @throws ModelNotFoundException when an identifier is unknown or belongs to another product
     */
    public function updateVariants(array $productVariants): void
    {
        if (is_null($this->product)) {
            throw new \RuntimeException('Error, unable to update the product variant. Call ProductManager::for($product) first.');
        }

        if ($productVariants === []) {
            return;
        }

        $submittedIds = array_keys($productVariants);
        $variants = $this->product->variants()->findMany($submittedIds)->keyBy('id');
        $missingIds = array_values(array_diff($submittedIds, $variants->keys()->all()));

        if ($missingIds !== []) {
            throw (new ModelNotFoundException)->setModel(ProductVariant::class, $missingIds);
        }

        foreach ($productVariants as $id => $variantData) {
            $variants->get($id)->update($variantData);
        }
    }

    public function getCombinations(?string $locale = null, bool $forStorefront = false): array
    {
        if (is_null($this->product)) {
            throw new \RuntimeException('Error, unable to fetch the features for the product. Call ProductManager::for($product) first.');
        }

        return ProductVariantManager::for($this->product)->getProductCombinations($locale ?? app()->getLocale(), $forStorefront);
    }

    /**
     * @param  string|null  $locale:  The optional locale (to force a locale different from the current app locale)
     */
    public function getVariants(?string $locale = null): array
    {
        if (is_null($this->product)) {
            throw new \RuntimeException('Error, unable to fetch the features for the product. Call ProductManager::for($product) first.');
        }

        return ProductVariantManager::for($this->product)->getVariants($locale ?? app()->getLocale());
    }

    public function for(Product $product): self
    {
        $this->product = $product;

        return $this;
    }
}
