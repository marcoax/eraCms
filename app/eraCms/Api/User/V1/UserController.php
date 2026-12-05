<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Api\User\V1\Requests\UpdateUserRequest;
use App\eraCms\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends BaseApiController
{
    use JsonApiResponse;

    public function show(Request $request)
    {
        $user = $request->user();

        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request)
    {
        $user = $request->user();

        $user->update($request->validated());

        return new UserResource($user);
    }

    /**
     * @return JsonResponse
     */
    public function update_password(Request $request)
    {
        $user = $request->user();
        $rules = config('eraCms.api.form_validation.user-update-password');
        $rules['password'] = $this->passwordRules();

        $validator = Validator::make($request->all(), $rules);

        $validator->after(function ($validator) use ($user, $request) {
            if (! isset($request['current_password']) || ! Hash::check($request['current_password'], $user->password)) {
                $validator->errors()->add('current_password', __('The provided password does not match your current password.'));
            }
        });

        if ($this->hasValidationErrors($validator)) {
            return $this->responseWithValidationError();
        }

        $user->update(['password' => $request->password]);

        return $this->responseSuccess()->apiResponse();

    }
}
