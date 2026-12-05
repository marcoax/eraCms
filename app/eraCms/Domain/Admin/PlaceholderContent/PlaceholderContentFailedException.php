<?php

namespace App\eraCms\Domain\Admin\PlaceholderContent;

use RuntimeException;

/**
 * The AI provider failed or answered something the form cannot use: a missing locale or
 * field, a text without the marker or past its limit. No field is filled.
 */
class PlaceholderContentFailedException extends RuntimeException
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
