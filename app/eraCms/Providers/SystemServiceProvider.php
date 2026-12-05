<?php

namespace App\eraCms\Providers;

use App\eraCms\Tools\PasswordRules;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class SystemServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function boot()
    {
        Password::defaults(fn () => PasswordRules::policy());
    }
}
