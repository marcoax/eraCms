<?php

namespace App\eraCms\Tools;

use App\eraCms\Domain\Website\Capability;
use Psr\SimpleCache\InvalidArgumentException;

class Features
{
    public static function hasReservedArea(): bool
    {
        return Capability::ReservedArea->enabled();
    }

    public static function hasFooterContact(): bool
    {
        return static::hasFeature('widgets:footer_contact');
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function hasFeature(string $feature): bool
    {
        return (bool) SettingHelper::getOption($feature);
    }

    public static function hasSetting(string $key): bool
    {
        return filled(SettingHelper::all()->get($key));
    }

    public static function getSetting(string $key, mixed $default = null): mixed
    {
        $value = SettingHelper::all()->get($key);

        return filled($value) ? $value : $default;
    }

    public static function hasIubenda(string $locale): bool
    {
        return filled(static::getIubendaSite())
            && filled(static::getIubendaCode($locale));
    }

    public static function getIubendaSite(): string
    {
        return (string) SettingHelper::all()->get('iubenda_site');
    }

    public static function getIubendaCode(string $locale): string
    {
        return (string) SettingHelper::all()->get("iubenda_code_{$locale}");
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function getFeature(string $feature): mixed
    {
        return SettingHelper::getOption($feature);
    }
}
