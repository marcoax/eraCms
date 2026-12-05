<?php

namespace App\eraCms\Admin\Controllers\Auth;

use App\eraCms\Tools\ActiveAccount;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    protected $guard = 'admin';

    protected $redirectTo = '/admin/';

    protected $broker = 'admin';

    use SendsPasswordResetEmails;

    public function showLinkRequestForm()
    {
        return view('admin.auth.email');
    }

    protected function guard()
    {
        return Auth::guard('admin');
    }

    protected function broker()
    {
        return Password::broker('admin');
    }

    /**
     * @return array<string, mixed>
     */
    protected function credentials(Request $request): array
    {
        return ActiveAccount::credentials($request->only('email'));
    }
}
