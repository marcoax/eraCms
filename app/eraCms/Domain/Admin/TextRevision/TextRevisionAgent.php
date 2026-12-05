<?php

namespace App\eraCms\Domain\Admin\TextRevision;

use App\eraCms\Admin\Dictionary\AiFeature;
use App\eraCms\Tools\Ai\StructuredAgent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Promptable;

/**
 * The agent of the Text Revision: the rules of the `admin.text_revision.prompt_instructions`
 * template for the chosen mode as instructions and one `text` as the answer, sent to the provider,
 * model and timeout of `eraCms.admin.text_revision`. No tools: the prompt carries the text.
 * Tests fake it with `TextRevisionAgent::fake()`. One agent revises one field in one locale,
 * plain text or the markup of a wysiwyg.
 */
class TextRevisionAgent implements StructuredAgent
{
    use Promptable;

    public function __construct(
        private readonly ?string $section,
        private readonly string $locale,
        private readonly TextRevisionMode $mode,
        private readonly bool $isHtml = false,
    ) {}

    public function instructions(): string
    {
        return view('admin.text_revision.prompt_instructions', ['mode' => $this->mode, 'html' => $this->isHtml])->render();
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return ['text' => $schema->string()->required()];
    }

    public function provider(): string
    {
        return self::configuredProvider();
    }

    public static function configuredProvider(): string
    {
        return (string) config('eraCms.admin.text_revision.provider');
    }

    /**
     * Null for the provider's default text model.
     */
    public function model(): ?string
    {
        $model = config('eraCms.admin.text_revision.model');

        return is_string($model) && $model !== '' ? $model : null;
    }

    public function timeout(): int
    {
        return (int) config('eraCms.admin.text_revision.timeout');
    }

    public function feature(): AiFeature
    {
        return AiFeature::TextRevision;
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
        return [$this->locale];
    }
}
