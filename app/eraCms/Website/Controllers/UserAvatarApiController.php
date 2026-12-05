<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Admin\Dictionary\MediaDiskType;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\User\Action\DeleteAvatarAction;
use App\eraCms\Domain\User\Action\SetAvatarAction;
use App\eraCms\Website\Requests\StoreUserAvatarRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class UserAvatarApiController extends Controller
{
    use JsonApiResponse;

    public function create(StoreUserAvatarRequest $request): JsonResponse
    {
        $user = auth_user();
        $path = $request->file('avatar')->store($user->id, MediaDiskType::Users->value);
        $result = new SetAvatarAction($user)->execute($path);
        if ($result) {
            return $this->responseSuccess()->apiResponse();
        }

        return $this->responseWithError();
    }

    public function delete(): JsonResponse
    {
        $user = auth_user();
        $result = new DeleteAvatarAction($user)->execute();
        if ($result) {
            return $this->responseSuccess()->apiResponse();
        }

        return $this->responseWithError();
    }
}
