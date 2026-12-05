<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

class SelectObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public bool $required;

    public int $hidden;

    public string $label;

    public int $display;

    public array $select_data;

    public string $extraMsg;

    public string $hint;

    public mixed $default_value;

    public function __construct(
        string $type = FormInputType::SELECT->value,
        array $select_data = [],
        bool $required = true,
        int $hidden = 0,
        string $label = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        mixed $default_value = '',

    ) {
        $this->type = $type;
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label;
        $this->display = $display;
        $this->select_data = $select_data;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
        $this->default_value = $default_value;
    }
}
