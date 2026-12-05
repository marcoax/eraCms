<?php

namespace App\eraCms\Domain\Admin\SeoSuggestion;

use RuntimeException;

/**
 * The provider failed or answered something the panel cannot use. An `insufficient`
 * verdict is an answer, not a failure.
 */
class SeoSuggestionFailedException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $diagnosis  Log context carried over from the AI failure, never a provider body.
     */
    public function __construct(string $message, private readonly array $diagnosis = [])
    {
        parent::__construct($message);
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return $this->diagnosis;
    }
}
