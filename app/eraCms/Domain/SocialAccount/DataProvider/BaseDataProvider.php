<?php

namespace App\eraCms\Domain\SocialAccount\DataProvider;

use App\eraCms\Domain\SocialAccount\Contracts\DataProvider;

class BaseDataProvider implements DataProvider
{
    public function mapDataObject($providerUser): array
    {
        return [
            'firstname' => $providerUser->name,
            'lastname' => '',
            'is_active' => 1,
            'email' => $providerUser->email,
        ];
    }
}
