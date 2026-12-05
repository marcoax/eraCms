<?php

namespace App\eraCms\Api\User\V1\Auth\Requests;

use App\eraCms\Api\User\V1\Requests\BaseApiFormRequest;
use App\eraCms\Tools\PasswordRules;

class CreateUserRequest extends BaseApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'firstname' => ['required', 'max:255'],
            'lastname' => ['required', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => PasswordRules::required(),
        ];
    }
}
