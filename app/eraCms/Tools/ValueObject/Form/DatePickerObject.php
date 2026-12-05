<?php

namespace App\eraCms\Tools\ValueObject\Form;

class DatePickerObject extends DateObject implements FormObjectContract
{
    public function __construct(
        bool $required = false,
        int $hidden = 0,
        string $label = '',
        string $placeholder = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        string|float|int $default_value = '',
        string $format = 'd-m-Y',
        array $validation = [],
    ) {
        parent::__construct(
            required: $required,
            hidden: $hidden,
            label: $label,
            placeholder: $placeholder,
            display: $display,
            extraMsg: $extraMsg,
            hint: $hint,
            default_value: $default_value,
            format: $format,
            cssClass: 'datepicker',
            validation: $validation,
        );
    }
}
