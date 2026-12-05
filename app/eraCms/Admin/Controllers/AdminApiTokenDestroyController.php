<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Api\Support\JsonApiResponse;
use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;

class AdminApiTokenDestroyController extends Controller
{
    use JsonApiResponse;

    public function __invoke(AdminUser $adminUser, int $token): JsonResponse
    {
        $adminUser->tokens()->whereKey($token)->firstOrFail()->delete();

        return $this->responseWithSuccess(__('admin.api_tokens.revoked'));
    }
}
