<?php

namespace App\eraCms\Domain\Product;

use App\eraCms\Domain\Product\Repositories\ProductAttributeGroup\ProductAttributeGroupRepositoryInterface;
use App\eraCms\Domain\Product\Repository\ProductVariant\ProductVariantRepositoryInterface;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;

class ProductVariantManager
{
    private ProductVariantRepositoryInterface $productVariantRepository;

    private ProductAttributeGroupRepositoryInterface $productAttributeGroupRepository;

    public function __construct(
        ProductVariantRepositoryInterface $productVariantRepository,
        ProductAttributeGroupRepositoryInterface $productAttributeGroupRepository
    ) {
        $this->productVariantRepository = $productVariantRepository;
        $this->productAttributeGroupRepository = $productAttributeGroupRepository;
    }

    private ?Product $product = null;

    /**
     * @param  string|null  $locale  : The optional locale (to force a locale different from the current app locale)
     */
    public function getProductCombinations(?string $locale = null, bool $forStorefront = false): array
    {
        if (is_null($this->product)) {
            throw new \RuntimeException('Error, unable to fetch the features for the product. Call ProductVariantManager::for($product) first.');
        }

        $locale = ($locale) ?: app()->getLocale();

        if (! $forStorefront) {
            return [
                'groups' => $this->getAttributeGroups($locale),
                'variants' => $this->getVariants($locale),
            ];
        }

        $variants = $this->getVariants($locale, forStorefront: true);

        return [
            'groups' => $variants === [] ? [] : $this->getAttributeGroups($locale, array_column($variants, 'id')),
            'variants' => $variants,
            'has_variants' => $variants !== [] || $this->product->hasVariants(),
        ];
    }

    /**
     * @param  string|null  $locale  : The optional locale (to force a locale different from the current app locale)
     */
    public function getVariants(?string $locale = null, bool $forStorefront = false): array
    {
        if (is_null($this->product)) {
            throw new \RuntimeException('Error, unable to fetch the features for the product. Call ProductVariantManager::for($product) first.');
        }

        $query = $this->product->variantsSortedByDefault()->with('combinations.group');
        if ($forStorefront) {
            $query->where('is_active', 1);
        }

        /** @var Collection<int, ProductVariant> $variants */
        $variants = $query->get();

        $richCombinations = [];
        $locale = ($locale) ?: app()->getLocale();

        foreach ($variants as $variant) {
            $limits = $this->product->quantityLimits($variant);
            $richCombinations[] = [
                'id' => $variant->id,
                'combination_path' => $variant->combination_path,
                'combination_label' => $variant->getCombinationLabel($locale),
                'display_label' => $variant->display_label,
                'product_id' => $variant->product_id,
                'code' => $variant->code,
                'ean13' => $variant->ean13,
                'upc' => $variant->upc,
                'quantity' => $variant->quantity,
                'quantity_step' => $limits['step'],
                'min_quantity' => $limits['min'],
                'max_quantity' => $limits['max'],
                'price' => $forStorefront ? $variant->customer_price : $variant->price,
                ...($forStorefront ? ['is_orderable' => $variant->isOrderable()] : []),
                'is_default' => $variant->is_default,
                'is_active' => $variant->is_active,
                'available_for_order' => $variant->available_for_order,
                'available_at' => $variant->available_at?->toDateString(),
                'sort' => $variant->sort,
                'image_url' => $variant->image_url,
                'attributes' => $this->mapProductVariantCombinations($variant),
            ];
        }

        return $richCombinations;
    }

    public function getAttributeGroups(?string $locale = null, array $attribute_ids = []): array
    {
        if (is_null($this->product)) {
            throw new \RuntimeException('Error, unable to fetch the features for the product. Call ProductVariantManager::for($product) first.');
        }

        $locale = ($locale) ?: app()->getLocale();

        $richCombinationsGroupData = $this->productVariantRepository->getAttributeListForProduct($this->product->id, $locale, $attribute_ids);
        $richCombinationsGroupIds = $richCombinationsGroupData
            ->unique('product_attribute_group_id')
            ->pluck('product_attribute_group_id')
            ->toArray();

        $richCombinationsGroupList = $this->productAttributeGroupRepository->whereIn($richCombinationsGroupIds);

        $richAttributeGroups = [];

        foreach ($richCombinationsGroupList as $group) {
            $richAttributeGroups[] = [
                'id' => $group->id,
                'label' => $group->{'name:'.$locale},
                'type' => $group->type->code,
                'sort' => $group->sort,
                'attributes' => $this->mapAttributesForGroup($richCombinationsGroupData, $group->id),
            ];
        }

        return $richAttributeGroups;
    }

    public function mapAttributesForGroup($richCombinationsGroup, int $groupId): array
    {
        $attributesForGroup = [];

        foreach ($richCombinationsGroup->where('product_attribute_group_id', $groupId) as $attribute) {
            $attributesForGroup[] = [
                'id' => $attribute->id,
                'name' => $attribute->name,
                'label' => $attribute->name,
                'product_attribute_group_id' => $attribute->product_attribute_group_id,
                'color' => $attribute->color,
                'sort' => $attribute->sort,
            ];
        }

        return $attributesForGroup;
    }

    public function mapProductVariantCombinations($variant): array
    {
        $combinations = [];
        foreach ($variant->combinations as $combination) {
            $combinations[] = [
                'id' => $combination->id,
                'product_attribute_group_id' => $combination->product_attribute_group_id,
                'name' => $combination->name,
                'color' => $combination->color,
                'sort' => $combination->sort,
            ];
        }

        return $combinations;
    }

    /**
     * @return $this
     */
    public function for($product): self
    {
        $this->product = $product;

        return $this;
    }
}
