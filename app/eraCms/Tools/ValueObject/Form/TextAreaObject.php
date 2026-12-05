<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

class TextAreaObject extends DataFormObject implements FormObjectContract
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

    public string $cssClassElement;

    public string $cssClassElementModal;

    public string $cssClass;

    public function __construct(

        bool $required = false,
        int $hidden = 0,
        string $label = '',
        string $placeholder = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        string|float|int $default_value = '',
        string $cssClassElement = '',
        string $cssClassElementModal = '',
        string $cssClass = ''
    ) {
        $this->type = FormInputType::TEXT->value;
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label ?: trans('admin.label.description');
        $this->placeholder = $placeholder ?: trans('admin.label.description');
        $this->display = $display;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
        $this->default_value = $default_value;
        $this->cssClassElement = $cssClassElement;
        $this->cssClassElementModal = $cssClassElementModal;

        $this->cssClass = $cssClass;

    }
}
