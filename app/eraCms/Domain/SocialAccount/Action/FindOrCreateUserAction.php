<?php

namespace App\eraCms\Domain\SocialAccount\Action;

use App\Models\SocialAccount;
use App\Models\User;

class FindOrCreateUserAction
{
    public function handle($providerUser, $provider)
    {
        $providerAccount = [
            'provider' => $provider,
            'provider_id' => $providerUser->getId(),
        ];

        $account = SocialAccount::firstWhere($providerAccount);

        if ($account) {
            return $account->user;
        }
        $user = User::firstWhere('email', $providerUser->getEmail());

        if (! $user) {
            $user = (new CreateUserAction)->handle($providerUser, $provider);
        }

        (new CreateNewIdentity)->handle($user, $providerUser, $provider);

        return $user;
    }

    public function resolveProvider($provider) {}
}
