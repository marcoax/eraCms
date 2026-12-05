<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Api\Support\JsonApiResponse;
use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Generates an API token for the signed-in operator. The plain-text token is in this response
 * only: the database keeps its hash. No abilities and no expiry: what it reads is decided by the
 * operator's roles at each request.
 */
class AdminApiTokenStoreController extends Controller
{
    use JsonApiResponse;

    public function __invoke(Request $request, AdminUser $adminUser): JsonResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:255']]);

        $token = $adminUser->createToken($validated['name']);

        return $this->setData(['token' => $token->plainTextToken])
            ->responseWithSuccess(__('admin.api_tokens.created'));
    }
}
