<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Tools\PasswordRules;

class PasswordObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public bool $required;

    public int $hidden;

    public string $label;

    public string $placeholder;

    public int $display;

    public string $extraMsg;

    public string $hint;

    public string|float|int $default_value;

    public array $validation;

    public bool $show_confirm;

    public bool $is_full_component;

    public string $label_confirmation;

    public string $template;

    public function __construct(

        bool $required = false,
        int $hidden = 0,
        string $label = '',
        string $placeholder = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        string $default_value = '',
        ?array $validation = [],
        bool $show_confirm = false,
        string $label_confirmation = ''
    ) {
        $this->type = FormInputType::PASSWORD->value;
        $this->template = 'password';
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label ?: trans('admin.label.password');
        $this->placeholder = $placeholder ?: trans('admin.label.password');
        $this->display = $display;
        $this->extraMsg = $extraMsg ?: PasswordRules::message();
        $this->hint = $hint;
        $this->default_value = $default_value;
        $this->validation = PasswordRules::optional();
        $this->show_confirm = $show_confirm;
        $this->label_confirmation = $label_confirmation ?: trans('admin.label.password_confirmation');
        $this->is_full_component = 1;
    }
}
