<?php

namespace App\eraCms\Tools;

use Illuminate\Support\Str;

class StringHelper
{
    /**
     * Cuts the text at the last whole word that fits the width.
     *
     * The separator is appended only when something was actually cut away.
     */
    public static function truncate(?string $string, int $stringWidth = 10, string $separator = '...'): string
    {
        $parts = preg_split('/([\s\n\r]+)/', strip_tags((string) $string), 0, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $partsCount = count($parts);
        $length = 0;
        $lastPart = 0;
        for (; $lastPart < $partsCount; $lastPart++) {
            $length += mb_strlen($parts[$lastPart]);

            if ($length > $stringWidth) {
                break;
            }
        }

        $truncated = trim(implode(array_slice($parts, 0, $lastPart)));

        return $lastPart < $partsCount ? $truncated.$separator : $truncated;
    }

    /**
     * This method is used to convert file sizes into human readable strings.
     *
     * An unknown size is a dash: it is not the same thing as an empty file.
     */
    public static function humanReadableFileSize(int|float|null $size): string
    {
        if ($size === null) {
            return '—';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $mod = 1024;
        $unitIndex = 0;
        $lastUnitIndex = count($units) - 1;

        while ($size >= $mod && $unitIndex < $lastUnitIndex) {
            $size /= $mod;
            $unitIndex++;
        }

        return round($size, 2).' '.$units[$unitIndex];
    }

    /**
     * @param  array<int, string>|string  $highlight_words
     */
    public static function highlightMultiKeywordsInString(string $sentence, array|string $highlight_words): string
    {
        if (! is_array($highlight_words)) {
            $highlight_words = array_filter(explode(' ', $highlight_words));
        }

        if ($highlight_words === []) {
            return $sentence;
        }

        $pattern = implode('|', array_map(
            static fn (string $word): string => preg_quote($word, '/'),
            $highlight_words
        ));

        return preg_replace_callback(
            "/\b(".$pattern.")\b/i",
            function ($matches) {
                return '<mark>'.$matches[0].'</mark>';
            },
            $sentence
        ) ?? $sentence;
    }

    /**
     * The text without tags. A `<br>` becomes a space so the words it separated
     * stay apart. Only a `<` that opens a tag or a comment is markup: a literal
     * one, as in `10<20`, is kept where `strip_tags()` would cut the rest.
     * Repeats until nothing changes, so fragments such as `<</b>/script>` cannot
     * join into a tag.
     */
    public static function withoutTags(?string $html): string
    {
        $text = (string) $html;

        do {
            $previous = $text;
            $text = preg_replace('/<br\s*\/?>/i', ' ', $text) ?? $text;
            $text = preg_replace('/<!--.*?-->|<\/?[a-z][^>]*>/is', '', $text) ?? $text;
        } while ($text !== $previous);

        return Str::squish($text);
    }

    public static function prettyUrl(?string $url = ''): string
    {
        return ($url) ? str_replace(['http://', 'https://', 'www.'], '', $url) : '';
    }

    /**
     * @return array<int, string>
     */
    public static function contentParts(?string $text): array
    {
        return preg_split('/<p>\s*<!-- pagebreak -->\s*<\/p>|<!-- pagebreak -->/', (string) $text) ?: [];
    }
}
