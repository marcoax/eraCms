<?php

namespace App\eraCms\SeoTools;

use RuntimeException;

class MissingRoutePatternException extends RuntimeException
{
    public function __construct(string $key, string $locale)
    {
        parent::__construct("No `routes.{$key}` pattern for locale `{$locale}`.");
    }
}
