<?php

namespace App\eraCms\Tools\Ai;

/**
 * Raw generated text and provider metadata without SDK response objects.
 * Zero token counts may mean the provider supplied no usage.
 */
readonly class TextGenerationResult
{
    public function __construct(
        public string $text,
        public ?string $model,
        public int $inputTokens,
        public int $outputTokens,
    ) {}
}
