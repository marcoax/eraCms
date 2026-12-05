<?php

namespace App\eraCms\Domain\SocialAccount\Controllers;

use App\eraCms\Domain\SocialAccount\Action\FindOrCreateUserAction;
use App\eraCms\Domain\SocialAccount\Support\RedirectUserAfterLogin;
use App\eraCms\Domain\Store\Support\AddCartToUserAfterLogin;
use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    use AddCartToUserAfterLogin;
    use RedirectUserAfterLogin;

    /**
     * Socialite checks the OAuth state against the one the redirect saved in this session: a missing or different state, like any provider error, goes back to the login page.
     */
    public function handleProviderCallback($provider)
    {
        try {
            $providerUser = Socialite::driver($provider)->user();
        } catch (Exception) {
            return redirect(url_locale('users/login'))->withErrors(['email' => __('auth.social_failed')]);
        }

        $user = (new FindOrCreateUserAction)->handle($providerUser, $provider);
        if (! $user->isActive()) {
            return redirect(url_locale('users/login'))->withErrors(['email' => __('auth.unauthorized')]);
        }

        Auth::login($user, true);
        $this->addCartToLoggedUser($user);

        return redirect($this->getRedirectAfterLogin());
    }

    public function reset($provider): string
    {
        return 'ok';
    }
}
