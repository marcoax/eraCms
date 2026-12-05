<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Api\Support\JsonApiResponse;
use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Laravel\Sanctum\PersonalAccessToken;

class AdminApiTokenIndexController extends Controller
{
    use JsonApiResponse;

    public function __invoke(AdminUser $adminUser): JsonResponse
    {
        $tokens = $adminUser->tokens()->latest('id')->get()->map(fn (PersonalAccessToken $token): array => [
            'id' => $token->id,
            'name' => $token->name,
            'created_at' => $token->created_at?->toIso8601String(),
            'last_used_at' => $token->last_used_at?->toIso8601String(),
        ]);

        $operator = auth_user('admin');

        return $this->setData([
            'canCreate' => $operator instanceof AdminUser && $operator->canCreateApiTokensFor($adminUser),
            'tokens' => $tokens->all(),
        ])->responseWithSuccess();
    }
}
