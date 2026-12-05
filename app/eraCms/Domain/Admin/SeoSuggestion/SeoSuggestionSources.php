<?php

namespace App\eraCms\Domain\Admin\SeoSuggestion;

use Illuminate\Support\Str;
use Stringable;

/**
 * The sources of one locale an SEO Suggestion is drawn from, as plain text: HTML
 * removed, entities decoded, whitespace collapsed, empty sources left out.
 *
 * It is also the one Placeholder Content detector, used both on the saved sources
 * when the edit form opens and on the current form values when the operator asks
 * for suggestions.
 */
final readonly class SeoSuggestionSources
{
    /**
     * @param  array<string, string>  $texts
     */
    private function __construct(public array $texts, private bool $hasPlaceholder) {}

    /**
     * Normalize the given fields of `$values`; any other key is ignored. A saved
     * value may be cast to a `Stringable` such as `HtmlString`. The texts share the
     * `source_max_chars` budget in the order of `$fields`: past it they are cut, not refused.
     * Placeholder Content is detected on the whole texts, before the cut.
     *
     * @param  array<string, mixed>  $values
     * @param  array<int, string>  $fields
     */
    public static function from(array $values, array $fields): self
    {
        $texts = [];
        $hasPlaceholder = false;
        $budget = (int) config('eraCms.admin.seo_suggestion.source_max_chars');

        foreach ($fields as $field) {
            $value = $values[$field] ?? null;
            $text = is_scalar($value) || $value instanceof Stringable ? self::plainText((string) $value) : '';
            $hasPlaceholder = $hasPlaceholder || self::containsPlaceholder($text);
            $text = rtrim(mb_substr($text, 0, max(0, $budget)));
            $budget -= mb_strlen($text);

            if ($text !== '') {
                $texts[$field] = $text;
            }
        }

        return new self($texts, $hasPlaceholder);
    }

    public function isEmpty(): bool
    {
        return $this->texts === [];
    }

    /**
     * Whether any source holds one of the configured Placeholder Content markers,
     * also past the `source_max_chars` budget.
     */
    public function hasPlaceholderContent(): bool
    {
        return $this->hasPlaceholder;
    }

    private static function containsPlaceholder(string $text): bool
    {
        $markers = array_filter(
            (array) config('eraCms.admin.seo_suggestion.placeholder_markers', []),
            fn (mixed $marker): bool => is_string($marker) && trim($marker) !== '',
        );

        return Str::contains($text, $markers, ignoreCase: true);
    }

    /**
     * Block-level tags and line breaks separate words; inline tags do not, so a word
     * split by markup (`Lo<strong>rem</strong>`) stays one word.
     * Also the plain text of the fields the AI Placeholder Content sends as context.
     */
    public static function plainText(string $value): string
    {
        $separated = preg_replace(
            '/<\/?(?:address|article|aside|blockquote|br|dd|div|dl|dt|figcaption|figure|footer|h[1-6]|header|hr|li|main|nav|ol|p|pre|section|table|td|th|tr|ul)\b[^>]*>/i',
            ' ',
            $value,
        );
        $text = html_entity_decode(strip_tags((string) $separated), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
