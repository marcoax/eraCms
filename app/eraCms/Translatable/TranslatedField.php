<?php

namespace App\eraCms\Translatable;

use Illuminate\Database\Eloquent\Model;

/**
 * A model field across locales: a translated field of a Secondary Locale carries
 * the locale in its form name and holds its value on the translation; anything
 * else keeps the bare name and the model's own attribute.
 */
class TranslatedField
{
    /**
     * @return array<string, string>
     */
    public static function locales(): array
    {
        $locales = config('app.locales');

        return [config('app.locale') => $locales[config('app.locale')]] + SecondaryLocales::all();
    }

    public static function name(Model $record, string $field, string $locale): string
    {
        return self::isTranslatedIn($record, $field, $locale) ? $field.'_'.$locale : $field;
    }

    public static function value(Model $record, string $field, string $locale): mixed
    {
        if (! self::isTranslatedIn($record, $field, $locale)) {
            return $record->getAttribute($field);
        }

        return method_exists($record, 'translate') ? $record->translate($locale)?->getAttribute($field) : null;
    }

    private static function isTranslatedIn(Model $record, string $field, string $locale): bool
    {
        return $locale !== config('app.locale') && in_array($field, $record->translatedAttributes ?? [], true);
    }
}
