<?php

namespace App\eraCms\Domain\Admin\SeoSuggestion;

use App\eraCms\Admin\Dictionary\AiFeature;
use App\eraCms\Tools\Ai\StructuredAgent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Promptable;

/**
 * The agent of the SEO Suggestions: the rules of the `admin.seo_suggestion.prompt_instructions`
 * template as instructions, a verdict with a reason and the options as answer, sent to the
 * provider, model and timeout of `eraCms.admin.seo_suggestion`. No tools: the prompt already
 * carries every datum. Tests fake it with `SeoSuggestionAgent::fake()`. One agent asks for one
 * locale of one Admin Section.
 */
class SeoSuggestionAgent implements StructuredAgent
{
    use Promptable;

    public function __construct(private readonly string $section, private readonly string $locale) {}

    public function instructions(): string
    {
        return view('admin.seo_suggestion.prompt_instructions')->render();
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'verdict' => $schema->string()->enum(['ok', 'insufficient'])->required(),
            'reason' => $schema->string()->required(),
            'options' => $schema->array()->items($schema->object(fn (JsonSchema $option): array => [
                'title' => $option->string()->required(),
                'description' => $option->string()->required(),
            ]))->required(),
        ];
    }

    public function provider(): string
    {
        return self::configuredProvider();
    }

    public static function configuredProvider(): string
    {
        return (string) config('eraCms.admin.seo_suggestion.provider');
    }

    public function model(): ?string
    {
        $model = config('eraCms.admin.seo_suggestion.model');

        return is_string($model) && $model !== '' ? $model : null;
    }

    public function timeout(): int
    {
        return (int) config('eraCms.admin.seo_suggestion.timeout');
    }

    public function feature(): AiFeature
    {
        return AiFeature::SeoSuggestion;
    }

    public function section(): string
    {
        return $this->section;
    }

    /**
     * @return list<string>
     */
    public function locales(): array
    {
        return [$this->locale];
    }
}
