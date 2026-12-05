<?php

namespace App\eraCms\Domain\Admin\TextRevision;

use RuntimeException;

/**
 * The AI provider failed or answered a proposal the field cannot take: no text, or a text
 * past the field's limit. The field is left as it is.
 */
class TextRevisionFailedException extends RuntimeException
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
