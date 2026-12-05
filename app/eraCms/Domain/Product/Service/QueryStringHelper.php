<?php

namespace App\eraCms\Domain\Product\Service;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class QueryStringHelper
{
    public $wordChunks = null;

    private int $maxChunk = 5;

    public function multiWordMapper(string $word, bool $sanitize = false): ?Collection
    {
        if ($sanitize) {
            $word = $this->removeWildCard(word: $word);
        }

        return $this->wordChunks = ($word) ? collect(array_filter(explode(' ', trim($word)))) : null;
    }

    public function removeWildCard(string $word): string
    {
        return str_replace(['?', '-', '.', '/', '(', ')', '+', '&'], '', $word);
    }

    public function hasWords(): bool
    {
        return $this->wordChunks?->count() > 1 && $this->wordChunks->count() <= $this->maxChunk;
    }

    public function setMaxChunk(int $maxChunk): self
    {
        $this->maxChunk = $maxChunk;

        return $this;
    }

    public function mapForFullTextBooleanMode()
    {
        return $this->wordChunks->map(function (string $chunk) {
            $item = str_ireplace('-', '', trim($chunk));
            if ($item) {
                return '+'.$item.'*';
            }
        })->implode(' ');
    }

    public function mapForFullTextBooleanModeExclude()
    {
        return $this->wordChunks->map(function (string $chunk) {
            $item = trim($chunk);
            if (Str::of($item)->startsWith('-')) {
                return $item.'*';
            }
            if ($item) {
                return '+'.$item.'*';
            }
        })->implode(' ');
    }

    public function mapForMultiWordLike(string $field)
    {
        return $this->wordChunks->map(function (string $chunk) use ($field) {
            return $field." like '%".$chunk."%'";
        })->implode(' and ');
    }
}
