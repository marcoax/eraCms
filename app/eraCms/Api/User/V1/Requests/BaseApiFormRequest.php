<?php

namespace App\eraCms\Api\User\V1\Requests;

use App\eraCms\Tools\ErrorCodes;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpFoundation\Response;

abstract class BaseApiFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator): void
    {
        $failedRules = $validator->failed();
        $errorCode = $this->encodeError($failedRules);

        $response = response()->json([
            'status' => 'KO',
            'error' => [
                'code' => $errorCode['code'],
                'title' => '',
                'description' => $errorCode['description'],
                'validation' => $validator->getMessageBag(),
            ],
            'message' => '',
            'server_time' => date('Y-m-d H:i:s'),
            'data' => null,
        ], Response::HTTP_UNPROCESSABLE_ENTITY);

        throw new HttpResponseException($response);
    }

    protected function encodeError(array $failedRules): array
    {
        if (data_get($failedRules, 'email')) {
            if (data_get($failedRules['email'], 'Unique')) {
                return ['code' => ErrorCodes::EmailAlreadyUsed, 'description' => 'email_already_used'];
            }
            if (isset($failedRules['email']['Email'])) {
                return ['code' => ErrorCodes::EmailInvalidFormat, 'description' => 'email_invalid_format'];
            }
        }
        if (isset($failedRules['password'])) {
            return ['code' => ErrorCodes::PasswordInvalidFormat, 'description' => 'invalid_password_format'];
        }

        return ['code' => ErrorCodes::InvalidParameters, 'description' => 'invalid_parameters'];
    }
}
