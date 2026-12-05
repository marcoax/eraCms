<?php

namespace App\eraCms\Domain\SocialAccount\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

class RedirectToProviderController extends Controller
{
    /**
     * Keeps redirectTo for after the login only when it is one of eraCms.security.redirectTo, the list the password login accepts.
     */
    public function __invoke(Request $request, $provider)
    {
        if (in_array($request->query('redirectTo'), config('eraCms.security.redirectTo'), true)) {
            $request->session()->put('redirectToAfterSocialLogin', $request->query('redirectTo'));
        } else {
            $request->session()->forget('redirectToAfterSocialLogin');
        }

        return Socialite::driver($provider)->redirect();
    }
}
