<?php

namespace App\eraCms\Tools;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use SensitiveParameter;

/**
 * The `eloquent-active` auth provider: the session guards recall a remember-me cookie through
 * retrieveByToken() without checking the account state, so a deactivated account would get a
 * new session from a cookie issued before the deactivation.
 */
class ActiveAccountUserProvider extends EloquentUserProvider
{
    /**
     * @param  mixed  $identifier
     * @param  string  $token
     */
    public function retrieveByToken($identifier, #[SensitiveParameter] $token): ?Authenticatable
    {
        $model = $this->createModel();

        $account = $this->newModelQuery($model)
            ->where(ActiveAccount::credentials([$model->getAuthIdentifierName() => $identifier]))
            ->first();

        $rememberToken = $account?->getRememberToken();

        return $rememberToken && hash_equals($rememberToken, $token) ? $account : null;
    }
}
