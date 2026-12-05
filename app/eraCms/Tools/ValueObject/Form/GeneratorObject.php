<?php

namespace App\eraCms\Tools\ValueObject\Form;

class GeneratorObject extends DataTypeObject
{
    protected int $length = 15;

    protected bool $unique = false;

    protected bool $usePrefix = false;

    protected string $generatorType = 'string';
}
