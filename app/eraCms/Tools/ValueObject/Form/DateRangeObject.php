<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

class DateRangeObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public bool $required;

    public int $hidden;

    public string $label;

    public string $placeholder;

    public int $display;

    public string $extraMsg;

    public string $hint;

    public string $default_value;

    public string $cssClassElement;

    public string $format;

    public string $cssClass;

    public array $validation;

    public array $config;

    public function __construct(

        bool $required = true,
        int $hidden = 0,
        string $label = '',
        string $placeholder = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        string $default_value = '',
        string $format = 'd-m-Y',
        string $cssClass = '',
        array $validation = [
            'date_start' => [
                'required',
                'date',
            ],
            'date_end' => [
                'required',
                'date',
                'after_or_equal:date_start',
            ],
        ],

    ) {

        $this->type = FormInputType::COMPONENT->value;
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label ?: trans('admin.label.date_start');
        $this->placeholder = $placeholder ?: trans('admin.label.date');
        $this->display = $display;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
        $this->default_value = $default_value;
        $this->cssClass = $cssClass ?: 'datepicker';
        $this->format = $format;
        $this->validation = $validation;
        $this->config = DateObject::pickerConfig($format);
    }
}
