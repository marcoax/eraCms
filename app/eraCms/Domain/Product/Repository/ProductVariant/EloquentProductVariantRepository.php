<?php

namespace App\eraCms\Domain\Product\Repositories\ProductVariant;

use App\eraCms\Domain\Product\Repository\ProductVariant\ProductVariantRepositoryInterface;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeTranslation;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentProductVariantRepository implements ProductVariantRepositoryInterface
{
    public function find($id): ProductVariant
    {
        return ProductVariant::find($id);
    }

    /**
     * This method is used to create a ProductVariant record.
     * for a given product.
     */
    public function createFromProduct($product): ProductVariant
    {
        return $product->variants()->create(
            [
                'price' => $product->price,
                'quantity' => 0,
                'is_active' => 1,
            ]
        );
    }

    public function getAttributeListForProduct(int $productId, string $locale, array $attributeIds = []): Collection
    {

        $productAttributeTable = (new ProductAttribute)->getTable();
        $productAttributeTranslationTable = (new ProductAttributeTranslation)->getTable();
        $productVariantTable = (new ProductVariant)->getTable();

        return DB::table($productAttributeTable)
            ->select(
                [
                    "$productAttributeTable.id",
                    "$productAttributeTable.product_attribute_group_id",
                    "$productAttributeTable.color",
                    "$productAttributeTable.sort",
                    "$productAttributeTranslationTable.name",
                ]
            )
            ->join('product_attribute_product_variant', function ($join) use ($productAttributeTable) {
                $join->on("$productAttributeTable.id", '=', 'product_attribute_product_variant.product_attribute_id');
            })
            ->join(
                $productAttributeTranslationTable,
                function ($join) use ($productAttributeTable, $productAttributeTranslationTable, $locale) {
                    $join->on("$productAttributeTable.id", '=', "$productAttributeTranslationTable.product_attribute_id")
                        ->where("$productAttributeTranslationTable.locale", '=', $locale);
                }
            )
            ->whereRaw(
                "product_attribute_product_variant.product_variant_id
                                IN( SELECT id
                                    FROM $productVariantTable
                                    WHERE  product_id = $productId
                                )"
            )
            ->when($attributeIds, function ($query, $attributeIds) {
                return $query->whereIn('product_attribute_product_variant.product_variant_id', $attributeIds);
            })
            ->groupBy($productAttributeTable.'.id')
            ->orderBy($productAttributeTable.'.product_attribute_group_id')
            ->orderBy($productAttributeTable.'.sort')
            ->orderBy($productAttributeTranslationTable.'.name')
            ->get();
    }

    public function findProductVariantByAttribute(int $productId, array $attributesIds): mixed
    {
        return ProductVariant::where('product_id', $productId)
            ->whereHas('combinations', function ($query) use ($attributesIds) {
                $query->whereIn('product_attribute_id', $attributesIds);
            })->get();
    }

    public function findProductVariantIdsByAttribute(int $productId, array $attributesIds): mixed
    {
        return $this->findProductVariantByAttribute($productId, $attributesIds)->pluck('id')->toArray();
    }
}
