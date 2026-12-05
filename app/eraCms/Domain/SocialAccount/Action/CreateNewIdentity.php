<?php

namespace App\eraCms\Domain\SocialAccount\Action;

use App\Models\User;

class CreateNewIdentity
{
    private User $user;

    public function handle(User $user, $providerUser, $provider)
    {
        $this->user = $user;

        return $this->addIdentity($providerUser, $provider);
    }

    public function addIdentity($providerUser, $provider)
    {
        return $this->user->identities()->create([
            'provider_id' => $providerUser->getId(),
            'provider' => $provider,
            'name' => $providerUser->getName(),
            'nickname' => $providerUser->getNickName(),
            'token' => $providerUser->token,
            'refresh_token' => $providerUser->refreshToken,
            'expires_at' => $providerUser->expiresIn !== null ? now()->addSeconds($providerUser->expiresIn) : null,
        ]);
    }
}
