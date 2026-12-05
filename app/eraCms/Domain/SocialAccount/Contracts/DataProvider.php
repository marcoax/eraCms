<?php

namespace App\eraCms\Domain\SocialAccount\Contracts;

interface DataProvider
{
    public function mapDataObject(array $providerUser);
}
