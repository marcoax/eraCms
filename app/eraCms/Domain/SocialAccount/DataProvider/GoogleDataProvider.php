<?php

namespace App\eraCms\Domain\SocialAccount\DataProvider;

use App\eraCms\Domain\SocialAccount\Contracts\DataProvider;

class GoogleDataProvider implements DataProvider
{
    public function mapDataObject($providerUser): array
    {
        return [
            'firstname' => data_get($providerUser, 'given_name', $providerUser->name),
            'lastname' => data_get($providerUser, 'family_name', null),
            'is_active' => 1,
            'email' => $providerUser->email,
        ];
    }
}
