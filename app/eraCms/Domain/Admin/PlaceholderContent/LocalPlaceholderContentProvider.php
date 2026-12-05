<?php

namespace App\eraCms\Domain\Admin\PlaceholderContent;

use App\eraCms\Domain\Admin\PlaceholderContent\Contracts\PlaceholderContentProvider;

class LocalPlaceholderContentProvider implements PlaceholderContentProvider
{
    public function __construct(private readonly PlaceholderContentPool $pool) {}

    public function isAvailable(): bool
    {
        return true;
    }

    public function generate(PlaceholderContentRequest $request): array
    {
        $values = [];

        foreach ($request->fields as $locale => $fields) {
            $pool = $this->pool->forLocale($locale);

            foreach ($fields as $field) {
                $values[$locale][$field->name] = $field->isLong
                    ? $this->longText($pool['paragraphs'], $field)
                    : $this->shortText($pool['titles'], $field, $locale, $request);
            }
        }

        return $values;
    }

    /**
     * @param  list<string>  $titles
     */
    private function shortText(array $titles, PlaceholderContentField $field, string $locale, PlaceholderContentRequest $request): string
    {
        shuffle($titles);

        foreach ($titles as $title) {
            $value = $this->fit($this->marked($title), $field->maxLength);

            if (! $request->isTaken($field, $locale, $value)) {
                return $value;
            }
        }

        $base = $this->marked($titles[0]);

        for ($counter = 2; ; $counter++) {
            $suffix = ' '.$counter;
            $value = $this->fit($base, $field->maxLength - mb_strlen($suffix)).$suffix;

            if (! $request->isTaken($field, $locale, $value)) {
                return $value;
            }
        }
    }

    /**
     * Exactly the size's words, drawn from the paragraphs in random order and
     * reused when they run out, the last one cut and closed by a full stop.
     *
     * @param  list<string>  $paragraphs
     */
    private function longText(array $paragraphs, PlaceholderContentField $field): string
    {
        $remaining = $field->size->words();
        $output = [];
        $words = preg_split('/\s+/u', $this->marked(''), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        while ($remaining > 0) {
            shuffle($paragraphs);

            foreach ($paragraphs as $paragraph) {
                $words = [...$words, ...(preg_split('/\s+/u', $paragraph, -1, PREG_SPLIT_NO_EMPTY) ?: [])];
                $words = array_slice($words, 0, $remaining);
                $remaining -= count($words);
                $output[] = rtrim(implode(' ', $words), ' ,;:.!?').'.';
                $words = [];

                if ($remaining <= 0) {
                    break;
                }
            }
        }

        return $field->isHtml
            ? implode('', array_map(fn (string $text): string => '<p>'.e($text).'</p>', $output))
            : implode("\n\n", $output);
    }

    private function marked(string $text): string
    {
        return trim(config('eraCms.admin.placeholder_content.marker').' '.$text);
    }

    private function fit(string $text, int $maxLength): string
    {
        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        $cut = mb_substr($text, 0, max(0, $maxLength + 1));
        $lastSpace = mb_strrpos($cut, ' ');

        return rtrim($lastSpace === false ? mb_substr($text, 0, max(0, $maxLength)) : mb_substr($cut, 0, $lastSpace), ' ,;:.');
    }
}
