<?php

namespace App\eraCms\Api\User\V1\Requests;

class ForgotPasswordRequest extends BaseApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
        ];
    }
}
