<?php

namespace App\eraCms\Admin\Dictionary;

use Illuminate\Database\Eloquent\Model;

enum SeoLanguageStatus: string
{
    case HIDDEN = 'hidden';
    case COMPLETE = 'complete';
    case INCOMPLETE = 'incomplete';
    case MISSING = 'missing';

    public static function forRecord(Model $record, string $locale): self
    {
        if (self::explicitValue($record, 'seo_no_index', $locale)) {
            return self::HIDDEN;
        }

        $title = preg_match('/[^\s\x{FEFF}]/u', (string) self::explicitValue($record, 'seo_title', $locale)) === 1;
        $description = preg_match('/[^\s\x{FEFF}]/u', (string) self::explicitValue($record, 'seo_description', $locale)) === 1;

        return match (true) {
            $title && $description => self::COMPLETE,
            $title || $description => self::INCOMPLETE,
            default => self::MISSING,
        };
    }

    /**
     * Explicit SEO values for a locale; content and translation fallbacks never count.
     *
     * @return array{title: string, description: string, noindex: bool}
     */
    public static function valuesForRecord(Model $record, string $locale): array
    {
        return [
            'title' => (string) self::explicitValue($record, 'seo_title', $locale),
            'description' => (string) self::explicitValue($record, 'seo_description', $locale),
            'noindex' => (bool) self::explicitValue($record, 'seo_no_index', $locale),
        ];
    }

    private static function explicitValue(Model $record, string $field, string $locale): mixed
    {
        if (in_array($field, $record->translatedAttributes ?? [], true)) {
            return method_exists($record, 'translate') ? $record->translate($locale, false)?->getAttribute($field) : null;
        }

        return $record->getAttribute($field);
    }
}
