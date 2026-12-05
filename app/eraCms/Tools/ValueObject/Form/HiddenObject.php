<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

class HiddenObject extends InputObject implements FormObjectContract
{
    public string $type = FormInputType::HIDDEN->value;

    public function __construct(?string $default_value = '')
    {
        $this->default_value = $default_value ?? '';
        parent::__construct(type: $this->type, default_value: $this->default_value);
    }
}
