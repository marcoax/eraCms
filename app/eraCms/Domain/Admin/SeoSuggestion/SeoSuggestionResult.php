<?php

namespace App\eraCms\Domain\Admin\SeoSuggestion;

/**
 * A provider's answer: `ok` with exactly three title and description pairs, or
 * `insufficient` with the reason and no options.
 */
final readonly class SeoSuggestionResult
{
    public const OPTION_COUNT = 3;

    /**
     * @param  array<int, array{title: string, description: string}>  $options
     */
    private function __construct(
        public SeoSuggestionVerdict $verdict,
        public string $reason,
        public array $options,
    ) {}

    /**
     * @param  array<int, mixed>  $options
     *
     * @throws SeoSuggestionFailedException When the options are not three filled title and description pairs.
     */
    public static function ok(array $options): self
    {
        $pairs = array_values(array_filter(array_map(
            fn (mixed $option): ?array => is_array($option) ? self::pair($option) : null,
            $options,
        )));

        if (count($options) !== self::OPTION_COUNT || count($pairs) !== self::OPTION_COUNT) {
            throw new SeoSuggestionFailedException('Expected '.self::OPTION_COUNT.' filled title and description pairs.');
        }

        return new self(SeoSuggestionVerdict::OK, '', $pairs);
    }

    public static function insufficient(string $reason): self
    {
        return new self(SeoSuggestionVerdict::INSUFFICIENT, $reason, []);
    }

    /**
     * @return array{verdict: string, reason: string, options: array<int, array{title: string, description: string}>}
     */
    public function toArray(): array
    {
        return [
            'verdict' => $this->verdict->value,
            'reason' => $this->reason,
            'options' => $this->options,
        ];
    }

    /**
     * @param  array<mixed>  $option
     * @return array{title: string, description: string}|null
     */
    private static function pair(array $option): ?array
    {
        $title = $option['title'] ?? null;
        $description = $option['description'] ?? null;

        if (! is_string($title) || ! is_string($description) || trim($title) === '' || trim($description) === '') {
            return null;
        }

        return ['title' => trim($title), 'description' => trim($description)];
    }
}
