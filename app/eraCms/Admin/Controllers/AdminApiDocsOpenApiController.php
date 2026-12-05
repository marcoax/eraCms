<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Api\Admin\V1\OpenApiDocument;
use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The OpenAPI document the signed-in operator's tokens get from `/api/admin/v1/openapi.json`,
 * served on the admin session for Swagger UI; `?download` makes it a file.
 */
class AdminApiDocsOpenApiController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var AdminUser $operator */
        $operator = auth_user('admin');

        $response = response()->json(new OpenApiDocument($operator, $request)->toArray(), options: JSON_UNESCAPED_SLASHES);

        return $request->has('download')
            ? $response->header('Content-Disposition', 'attachment; filename="eracms-admin.openapi.json"')
            : $response;
    }
}
