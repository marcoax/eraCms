<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

class ColorPickerObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public bool $required;

    public int $hidden;

    public ?string $label;

    public int $display;

    public mixed $default_value;

    public string $extraMsg;

    public string $hint;

    public function __construct(
        ?string $label = null,
        bool $required = false,
        int $hidden = 0,
        int $display = 1,
        mixed $default_value = '',
        string $extraMsg = '',
        string $hint = ''
    ) {
        $this->type = FormInputType::COLOR->value;
        $this->label = $label ?? 'Color Picker';
        $this->required = $required;
        $this->hidden = $hidden;
        $this->display = $display;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
        $this->default_value = $default_value;
    }
}
