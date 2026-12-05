<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Tools\PasswordRules;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UpdatePasswordController extends Controller
{
    public function update_password(Request $request): RedirectResponse
    {
        $user = auth_user();

        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'string'],
            'password' => $this->passwordRules(),
        ])->after(function ($validator) use ($user, $request) {
            if (! isset($request['current_password']) || ! Hash::check($request['current_password'], $user->password)) {
                $validator->errors()->add('current_password', __('The provided password does not match your current password.'));
            }
        });

        if ($validator->fails()) {
            return redirect(url_locale('/users/profile').'#update-password')->withErrors($validator);
        }

        $user->forceFill([
            'password' => request('password'),
        ])->save();

        return redirect(url_locale(route('user.profile')))->with('success', trans('users.profile.update_password_success'));
    }

    public function passwordRules(): array
    {
        return PasswordRules::required();
    }
}
