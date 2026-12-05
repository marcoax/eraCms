<?php

namespace App\eraCms\Tools\Contracts;

/**
 * Implemented by the models whose reads go through the file cache, so that a write path
 * can drop that cache without asking whether the method happens to exist.
 *
 * The App\eraCms\Tools\Cachable trait provides the implementation.
 */
interface ClearsCache
{
    public function clearCache(): void;
}
