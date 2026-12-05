<?php

namespace App\eraCms\Api\Admin\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostmanCollectionController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(
            PostmanCollection::fromOpenApi(new OpenApiDocument($request->user('admin-api'), $request)->toArray()),
            options: JSON_UNESCAPED_SLASHES,
        );
    }
}
