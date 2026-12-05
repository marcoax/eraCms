<?php

namespace App\eraCms\Domain\SocialAccount\Action;

use App\Models\User;
use Illuminate\Support\Str;

class CreateUserAction
{
    private $providerUser;

    private string $provider;

    /**
     * @return mixed
     */
    public function handle($providerUser, $provider)
    {
        $this->providerUser = $providerUser;
        $this->provider = $provider;

        return $this->addNewUser();
    }

    /**
     * @return mixed
     */
    public function addNewUser()
    {
        return User::forceCreate([
            ...$this->dataProviderBag(),
            'password' => Str::password(),
        ]);
    }

    /**
     * @return mixed
     */
    public function dataProviderBag()
    {
        return $this->resolveDataProviderBag();
    }

    /**
     * @return mixed
     */
    public function resolveDataProviderBag()
    {
        $dataProviderClassName = ($this->dataProviderExist($this->provider))
            ? $this->resolveDataProviderNamespace($this->provider)
            : $this->resolveDataProviderNamespace('base');

        return (new $dataProviderClassName)->mapDataObject($this->providerUser);
    }

    /**
     * @return bool
     */
    public function dataProviderExist($provider)
    {
        return class_exists($this->resolveDataProviderNamespace($provider));
    }

    /**
     * @return string
     */
    public function resolveDataProviderNamespace($provider)
    {
        return 'App\eraCms\Domain\SocialAccount\DataProvider\\'.ucfirst(Str::camel($provider)).'DataProvider';
    }
}
