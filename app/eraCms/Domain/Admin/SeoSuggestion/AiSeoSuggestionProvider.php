<?php

namespace App\eraCms\Domain\Admin\SeoSuggestion;

use App\eraCms\Domain\Admin\SeoSuggestion\Contracts\SeoSuggestionProvider;
use App\eraCms\Tools\Ai\AiGenerationFailedException;
use App\eraCms\Tools\Ai\AiGenerator;

/**
 * The provider of the `ai` driver: the data of the request rendered from `admin.seo_suggestion.prompt`,
 * sent to `SeoSuggestionAgent`. The structured answer is accepted only as `ok` with three filled options or `insufficient` with a reason, and
 * clamped first: markup removed, options at most twice their recommended length, reason cut.
 */
class AiSeoSuggestionProvider implements SeoSuggestionProvider
{
    public const REASON_MAX_LENGTH = 500;

    public function __construct(private readonly AiGenerator $ai) {}

    public function isAvailable(): bool
    {
        return $this->ai->hasCredentials(SeoSuggestionAgent::configuredProvider());
    }

    public function suggest(SeoSuggestionRequest $request): SeoSuggestionResult
    {
        try {
            $answer = $this->ai->generateStructured(new SeoSuggestionAgent($request->section, $request->locale), view('admin.seo_suggestion.prompt', [
                'request' => $request,
                'language' => config('app.locales.'.$request->locale, $request->locale),
            ])->render());
        } catch (AiGenerationFailedException $failure) {
            throw new SeoSuggestionFailedException($failure->getMessage(), $failure->context());
        }

        return $this->result($answer, $request);
    }

    /**
     * @param  array<mixed>  $answer
     *
     * @throws SeoSuggestionFailedException When the answer is neither a usable `ok` nor an `insufficient` with a reason.
     */
    private function result(array $answer, SeoSuggestionRequest $request): SeoSuggestionResult
    {
        $reason = is_string($answer['reason'] ?? null) ? rtrim(mb_substr(self::plain($answer['reason']), 0, self::REASON_MAX_LENGTH)) : '';

        return match ($answer['verdict'] ?? null) {
            'ok' => SeoSuggestionResult::ok(is_array($answer['options'] ?? null) ? $this->options($answer['options'], $request) : []),
            'insufficient' => $reason !== ''
                ? SeoSuggestionResult::insufficient($reason)
                : throw new SeoSuggestionFailedException('An insufficient verdict without a reason.'),
            default => throw new SeoSuggestionFailedException('The answer has no known verdict.'),
        };
    }

    /**
     * @param  array<mixed>  $options
     * @return array<mixed>
     *
     * @throws SeoSuggestionFailedException When a title or description is more than twice its recommended length.
     */
    private function options(array $options, SeoSuggestionRequest $request): array
    {
        $maxLengths = ['title' => 2 * $request->titleMaxLength, 'description' => 2 * $request->descriptionMaxLength];

        return array_map(function (mixed $option) use ($maxLengths): mixed {
            if (! is_array($option)) {
                return $option;
            }

            foreach ($maxLengths as $field => $maxLength) {
                if (! is_string($option[$field] ?? null)) {
                    continue;
                }

                $option[$field] = self::plain($option[$field]);

                if (mb_strlen($option[$field]) > $maxLength) {
                    throw new SeoSuggestionFailedException('An option '.$field.' is more than twice its recommended length.');
                }
            }

            return $option;
        }, $options);
    }

    private static function plain(string $text): string
    {
        return trim(strip_tags($text));
    }
}
