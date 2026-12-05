<?php

namespace App\eraCms\Domain\Admin\Service;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

final class AdminSectionResolver
{
    /** Resolve an admin label using the supplied code under `admin.models`, then the configured title. */
    public static function label(string $labelCode, string $title): string
    {
        foreach (['admin.models.'.$labelCode, 'admin.'.$title] as $key) {
            if (! Lang::has($key)) {
                continue;
            }

            $translation = __($key);
            if (is_string($translation)) {
                return $translation;
            }
        }

        return $title;
    }

    /**
     * Resolve a submenu entry to the declared section of the same code, with the inline entry as fallback.
     *
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    public static function submenuEntry(string $code, array $entry): array
    {
        $section = config("eraCms.admin.list.section.{$code}");

        return is_array($section) ? $section : $entry;
    }

    /**
     * Select the configured destination before generating or validating its URL.
     *
     * @param  array<string, mixed>  $entry
     * @return array{source: 'route'|'extra_url'|'model', value: mixed}
     */
    public static function destination(array $entry): array
    {
        if ($entry['route'] ?? null) {
            return ['source' => 'route', 'value' => $entry['route']];
        }

        if ($entry['extra_url'] ?? null) {
            return ['source' => 'extra_url', 'value' => $entry['extra_url']];
        }

        return ['source' => 'model', 'value' => $entry['model'] ?? null];
    }

    /**
     * Generate the navigation URL from the selected destination.
     *
     * @param  array<string, mixed>  $entry
     */
    public static function resolveUrl(array $entry): string
    {
        ['source' => $source, 'value' => $value] = self::destination($entry);

        if ($source === 'route') {
            return route($value);
        }

        return Str::startsWith($value, ['http', 'https'])
            ? $value
            : ma_get_admin_list_url($value);
    }
}
