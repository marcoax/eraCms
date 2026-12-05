<?php

namespace App\eraCms\Api\User\V1\Auth\Requests;

use App\eraCms\Api\User\V1\Requests\BaseApiFormRequest;

class LoginRequest extends BaseApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required'],
        ];
    }
}
