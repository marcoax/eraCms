<?php

namespace App\eraCms\Admin\Controllers\Api;

use App\eraCms\Domain\Product\Facades\ProductCombinationGenerator;
use App\eraCms\Resources\ProductVariantResource;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class AdminProductVariantController extends ApiController
{
    public function findByProductId(string $product_id): AnonymousResourceCollection
    {
        return ProductVariantResource::collection(Product::query()->findOrFail($product_id)->variants()->get());
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function generate(string $product_id): JsonResponse
    {
        $product = Product::query()->findOrFail($product_id);
        ProductCombinationGenerator::for($product)->generateMultipleCombination(request()->get('options'));

        return $this->responseWithSuccess();
    }

    public function destroy(string $product_id, int $variant): JsonResponse
    {
        /** @var ProductVariant $item */
        $item = Product::query()->findOrFail($product_id)->variants()->findOrFail($variant);
        $item->delete();

        return $this->responseWithSuccess(trans('admin.message.variant_deleted'));
    }
}
