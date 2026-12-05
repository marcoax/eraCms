<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Domain\Product\Resources\ProductResource;
use App\eraCms\Domain\Product\Service\ProductSearchService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogueApiController extends BaseApiController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $search_parameters = collect($request->all());
        $results = (new ProductSearchService)->execute($search_parameters);
        $data = $results->with('price_rules')->withExists('variants')->paginate(24);
        $data->appends($request->all());

        return ProductResource::collection($data);
    }
}
