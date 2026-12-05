<?php

namespace App\eraCms\Website\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool hasReservedArea()
 * @method static bool hasFooterContact()
 * @method static bool hasFeature(string $feature)
 * @method static bool hasSetting(string $key)
 * @method static mixed getSetting(string $key, mixed $default = null)
 * @method static bool hasIubenda(string $locale)
 * @method static string getIubendaSite()
 * @method static string getIubendaCode(string $locale)
 *
 **/
class EraFeatures extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'EraFeatures';
    }
}
