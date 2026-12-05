<?php

namespace App\eraCms\Translatable\Exception;

class LocalesNotDefinedException extends \Exception
{
    public static function make(): self
    {
        return new self('Define at least one locale in config/translatable.php (translatable.locales).');
    }
}
