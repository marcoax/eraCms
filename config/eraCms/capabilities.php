<?php

use App\eraCms\Domain\Website\Capability;

/*
|--------------------------------------------------------------------------
| Capabilities
|--------------------------------------------------------------------------
|
| The parts of the website an installation chooses to have or not. Each
| key is a case of App\eraCms\Domain\Website\Capability, which also knows
| the Capabilities it requires: read the effective value through the enum,
| never from here. Run `php artisan eracms:configure` to change them.
|
*/
return [
    'reserved-area' => filter_var(env(Capability::ReservedArea->envKey(), true), FILTER_VALIDATE_BOOLEAN),
    'store' => filter_var(env(Capability::Store->envKey(), true), FILTER_VALIDATE_BOOLEAN),
    'newsletter' => filter_var(env(Capability::Newsletter->envKey(), true), FILTER_VALIDATE_BOOLEAN),
    'contact-form' => filter_var(env(Capability::ContactForm->envKey(), true), FILTER_VALIDATE_BOOLEAN),
    'user-api' => filter_var(env(Capability::UserApi->envKey(), true), FILTER_VALIDATE_BOOLEAN),
];
