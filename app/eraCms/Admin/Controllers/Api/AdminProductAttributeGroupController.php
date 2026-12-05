<?php

namespace App\eraCms\Admin\Controllers\Api;

use App\eraCms\Resources\ProductAttributeGroupResource;
use App\Models\ProductAttributeGroup;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminProductAttributeGroupController extends ApiController
{
    public function index(): AnonymousResourceCollection
    {
        return ProductAttributeGroupResource::collection(
            ProductAttributeGroup::with('values')->orderBy('sort')->get()
        );
    }
}
