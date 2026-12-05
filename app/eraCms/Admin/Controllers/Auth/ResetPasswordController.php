<?php

namespace App\eraCms\Admin\Controllers\Auth;

use App\eraCms\Tools\ActiveAccount;
use App\eraCms\Tools\PasswordRules;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    protected string $redirectTo = '';

    protected string $redirectPath = '';

    protected $guard = 'admin';

    protected $broker = 'admin';

    use ResetsPasswords;

    public function __construct()
    {
        $this->redirectTo = admin_resolve_path();
        $this->redirectPath = admin_resolve_path();
    }

    protected function guard()
    {
        return Auth::guard('admin');
    }

    public function broker()
    {
        return Password::broker('admin');
    }

    public function showResetForm(Request $request, $token = null)
    {
        return view('admin.auth.reset')->with(
            ['token' => $token, 'email' => $request->email]
        );
    }

    protected function resetPassword($user, $password)
    {
        $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();
        $this->guard()->login($user);
    }

    protected function rules()
    {
        return [
            'token' => 'required',
            'email' => 'required|email',
            'password' => PasswordRules::required(),
        ];
    }

    protected function sendResetFailedResponse(Request $request, $response)
    {
        if ($response == 'passwords.user') {
            $response = 'passwords.invalid';
        }

        return redirect()->back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => trans($response)]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function credentials(Request $request): array
    {
        return ActiveAccount::credentials($request->only('email', 'password', 'password_confirmation', 'token'));
    }
}
