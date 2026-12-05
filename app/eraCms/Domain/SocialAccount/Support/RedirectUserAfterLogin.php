<?php

namespace App\eraCms\Domain\SocialAccount\Support;

trait RedirectUserAfterLogin
{
    /**
     * The destination RedirectToProviderController kept in the session, or the user dashboard.
     */
    public function getRedirectAfterLogin(): string
    {
        return (string) request()->session()->pull('redirectToAfterSocialLogin', url_locale('users/dashboard'));
    }
}
