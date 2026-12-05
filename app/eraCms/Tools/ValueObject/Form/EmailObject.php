<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

class EmailObject extends InputObject implements FormObjectContract
{
    public array $validation;

    public function __construct(

        bool $required = true,
        int $hidden = 0,
        string $label = '',
        string $placeholder = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        string $default_value = '',
        array $validation = ['required', 'Between:3,64', 'Email', 'is_unique']

    ) {

        parent::__construct(required: $required, hidden: $hidden, label: $label, placeholder: $placeholder, display: $display, extraMsg: $extraMsg, hint: $hint);
        $this->type = FormInputType::EMAIL->value;
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label ?: trans('admin.label.email');
        $this->placeholder = $placeholder ?: trans('admin.label.email');
        $this->display = $display;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
        $this->default_value = $default_value;
        $this->validation = $validation;
    }
}
