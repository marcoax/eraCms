<?php

namespace App\eraCms\Admin\Dictionary;

use RuntimeException;

class UnknownListFieldTypeException extends RuntimeException
{
    public function __construct(string $type)
    {
        parent::__construct("No `ListFieldType` case for the list column type `{$type}`.");
    }
}
