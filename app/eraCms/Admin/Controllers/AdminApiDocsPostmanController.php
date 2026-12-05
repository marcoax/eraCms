<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Api\Admin\V1\OpenApiDocument;
use App\eraCms\Api\Admin\V1\PostmanCollection;
use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminApiDocsPostmanController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var AdminUser $operator */
        $operator = auth_user('admin');

        return response()->json(
            PostmanCollection::fromOpenApi(new OpenApiDocument($operator, $request)->toArray()),
            options: JSON_UNESCAPED_SLASHES,
        )->header('Content-Disposition', 'attachment; filename="eracms-admin.postman_collection.json"');
    }
}
