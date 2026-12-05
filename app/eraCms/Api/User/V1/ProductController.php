<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Resources\ProductsResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends BaseApiController
{
    use JsonApiResponse;

    /**
     * `price_rules` feeds `price_rule_badge`, loaded once for the page as the website lists do.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return ProductsResource::collection($this->paginate(
            Product::query()
                ->visibleForStore()
                ->publicListing()
                ->with(['price_rules', ...$this->productIncludes($request)]),
            $request,
        ))->additional(['meta' => $this->localeMeta()]);
    }

    public function show(Request $request, int $id): ProductsResource
    {
        $product = Product::query()
            ->publishedTranslated()
            ->visibleForStore()
            ->with($this->productIncludes($request))
            ->findOrFail($id);

        return new ProductsResource($product)->additional(['meta' => $this->localeMeta()]);
    }

    /**
     * The requested includes among those the resource declares (R38); `variants`
     * loads only the active ones it serves, with the attributes and groups its
     * payload embeds.
     *
     * @return array<int|string, string|\Closure>
     */
    private function productIncludes(Request $request): array
    {
        $includes = $this->requestedIncludes(ProductsResource::relationshipNames(), $request);

        if (! in_array('variants', $includes, true)) {
            return $includes;
        }

        return [
            ...array_values(array_diff($includes, ['variants'])),
            'variants' => Product::constrainToOrderedActiveVariants(...),
            'variants.combinations.group.type',
        ];
    }
}
