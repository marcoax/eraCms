<?php

namespace App\eraCms\Domain\Admin\SeoSuggestion;

use App\eraCms\Domain\Admin\SeoSuggestion\Contracts\SeoSuggestionProvider;

/**
 * The provider of the `simulated` driver, for tests and development: no network, no API key.
 *
 * It derives deterministic options from the source title, skipping the ones to
 * avoid, so Regenerate shows three new ones. `eraCms.admin.seo_suggestion.simulated.mode`
 * switches it to the `insufficient` answer or to a failure, to check those states.
 */
class SimulatedSeoSuggestionProvider implements SeoSuggestionProvider
{
    public function isAvailable(): bool
    {
        return true;
    }

    public function suggest(SeoSuggestionRequest $request): SeoSuggestionResult
    {
        return match (config('eraCms.admin.seo_suggestion.simulated.mode')) {
            'error' => throw new SeoSuggestionFailedException('Simulated provider failure.'),
            'insufficient' => SeoSuggestionResult::insufficient(trans('admin.seo_suggestion.simulated_insufficient', [], $request->locale)),
            default => SeoSuggestionResult::ok($this->options($request)),
        };
    }

    /**
     * @return array<int, array{title: string, description: string}>
     */
    private function options(SeoSuggestionRequest $request): array
    {
        $title = $request->sources['title'] ?? array_values($request->sources)[0] ?? '';
        $text = implode(' ', array_diff_key($request->sources, ['title' => true])) ?: $title;
        $context = '['.$request->tone.($request->guidelines !== '' ? ' / seo.md' : '').'] ';
        $avoided = array_column($request->avoid, 'title');
        $lastAvoidingVariant = SeoSuggestionResult::OPTION_COUNT + count($avoided);
        $options = [];

        for ($variant = 1; count($options) < SeoSuggestionResult::OPTION_COUNT; $variant++) {
            $option = [
                'title' => $this->variantTitle($title, $request->siteName, $variant, $request->titleMaxLength),
                'description' => $this->fit($context.($variant > 1 ? $title.'. '.$text : $text), $request->descriptionMaxLength),
            ];

            // Past that variant, lengths too short to keep the titles distinct would loop forever.
            if ($variant > $lastAvoidingVariant || ! in_array($option['title'], $avoided, true)) {
                $options[] = $option;
            }
        }

        return $options;
    }

    private function variantTitle(string $title, string $siteName, int $variant, int $maxLength): string
    {
        [$prefix, $suffix] = match ($variant) {
            1 => ['', ''],
            2 => ['', ' | '.$siteName],
            3 => [$siteName.': ', ''],
            default => ['', ' ('.$variant.')'],
        };

        return $this->fit($prefix.$this->fit($title, $maxLength - mb_strlen($prefix.$suffix)).$suffix, $maxLength);
    }

    private function fit(string $text, int $maxLength): string
    {
        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        return $maxLength > 1 ? rtrim(mb_substr($text, 0, $maxLength - 1)).'…' : mb_substr($text, 0, max(0, $maxLength));
    }
}
