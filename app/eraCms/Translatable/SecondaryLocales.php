<?php

namespace App\eraCms\Translatable;

class SecondaryLocales
{
    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array_diff_key(config('app.locales'), [config('app.locale') => null]);
    }
}
