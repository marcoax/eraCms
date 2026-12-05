<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Api\User\V1\Requests\ForgotPasswordRequest;
use App\eraCms\Tools\ActiveAccount;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\JsonResponse;

class ForgotPasswordController extends BaseApiController
{
    use JsonApiResponse;
    use SendsPasswordResetEmails;

    public function __construct()
    {
        $this->middleware('guest');
    }

    public function sendResetLinkEmail(ForgotPasswordRequest $request): JsonResponse
    {
        $this->broker()->sendResetLink(
            ActiveAccount::credentials($request->safe()->only('email'))
        );

        return $this->responseSuccess(__('passwords.sent'))->apiResponse();
    }
}
