<?php

namespace App\eraCms\Admin\Dictionary;

use RuntimeException;

class UnknownSearchFieldTypeException extends RuntimeException
{
    public function __construct(string $type)
    {
        parent::__construct("No `SearchFieldType` case for the searchable field type `{$type}`.");
    }
}
