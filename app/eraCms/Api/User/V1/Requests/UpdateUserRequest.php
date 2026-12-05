<?php

namespace App\eraCms\Api\User\V1\Requests;

class UpdateUserRequest extends BaseApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('data')) {
            $this->merge($this->input('data'));
        }
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'firstname' => ['required', 'max:255'],
            'lastname' => ['required', 'max:255'],
            'email' => ['required', 'Between:3,64', 'email', 'unique:users,email,'.$userId],
        ];
    }
}
