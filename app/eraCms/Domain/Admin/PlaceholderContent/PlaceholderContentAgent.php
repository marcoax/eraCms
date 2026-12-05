<?php

namespace App\eraCms\Domain\Admin\PlaceholderContent;

use App\eraCms\Admin\Dictionary\AiFeature;
use App\eraCms\Tools\Ai\StructuredAgent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Promptable;

/**
 * The agent of the AI-generated Placeholder Content: the rules of the
 * `admin.placeholder_content.prompt_instructions` template as instructions, the locales as keys
 * and the field names as sub-keys of the answer, sent to the provider, model and timeout of
 * `eraCms.admin.placeholder_content`. No tools: the prompt already carries every datum. Tests
 * fake it with `PlaceholderContentAgent::fake()`. One agent asks for every locale of one Admin Section.
 */
class PlaceholderContentAgent implements StructuredAgent
{
    use Promptable;

    /**
     * @param  array<string, list<string>>  $fields  Locale to the names of the fields to fill in it.
     */
    public function __construct(private readonly ?string $section, private readonly array $fields) {}

    public function instructions(): string
    {
        return view('admin.placeholder_content.prompt_instructions')->render();
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return array_map(
            fn (array $names): mixed => $schema->object(array_fill_keys($names, $schema->string()->required()))->required(),
            $this->fields,
        );
    }

    public function provider(): string
    {
        return self::configuredProvider();
    }

    public static function configuredProvider(): string
    {
        return (string) config('eraCms.admin.placeholder_content.provider');
    }

    /**
     * Null for the provider's default text model.
     */
    public function model(): ?string
    {
        $model = config('eraCms.admin.placeholder_content.model');

        return is_string($model) && $model !== '' ? $model : null;
    }

    public function timeout(): int
    {
        return (int) config('eraCms.admin.placeholder_content.timeout');
    }

    public function feature(): AiFeature
    {
        return AiFeature::PlaceholderContent;
    }

    public function section(): ?string
    {
        return $this->section;
    }

    /**
     * @return list<string>
     */
    public function locales(): array
    {
        return array_keys($this->fields);
    }
}
