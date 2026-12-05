<?php

namespace App\eraCms\Domain\User\Action;

use App\eraCms\Domain\User\Contracts\EraCmsRegistersUser;
use App\eraCms\Tools\PasswordRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class RegisterUser implements EraCmsRegistersUser
{
    /**
     * @return mixed
     */
    public function handle($data)
    {
        $validated = $this->validatorData($data);
        $validated['is_active'] = 1;

        return User::create($validated);
    }

    protected function validatorData($data): array
    {
        return Validator::make($data, [
            'firstname' => ['required', 'max:255'],
            'lastname' => ['required', 'max:255'],
            'email' => 'required|email|max:255|unique:users',
            'password' => PasswordRules::required(),
        ])->validateWithBag('account');
    }
}
