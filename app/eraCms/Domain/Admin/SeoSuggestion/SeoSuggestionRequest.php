<?php

namespace App\eraCms\Domain\Admin\SeoSuggestion;

final readonly class SeoSuggestionRequest
{
    public const MAX_AVOIDED_OPTIONS = 30;

    /**
     * @param  array<string, string>  $sources  Field name to plain text, empty sources left out.
     * @param  array<int, array{title: string, description: string}>  $avoid
     */
    public function __construct(
        public array $sources,
        public string $locale,
        public array $avoid,
        public int $titleMaxLength,
        public int $descriptionMaxLength,
        public string $siteName,
        public string $section,
        public string $contentType,
        public string $tone,
        public string $guidelines,
    ) {}
}
