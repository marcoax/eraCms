<?php

namespace App\eraCms\Tools\ValueObject\Form;

class ReadOnlyObject extends InputObject implements FormObjectContract
{
    public function __construct(?string $default_value = '')
    {
        $this->default_value = $default_value ?? '';
        parent::__construct(default_value: $this->default_value, readonly: true);
    }
}
