<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

/**
 * A time-only field, typed and stored as `H:i`.
 */
class TimePickerObject extends DateObject implements FormObjectContract
{
    public function __construct(
        bool $required = false,
        int $hidden = 0,
        string $label = '',
        string $placeholder = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        string $default_value = '',
        array $validation = [],
    ) {
        parent::__construct(
            required: $required,
            hidden: $hidden,
            label: $label ?: trans('admin.label.time'),
            placeholder: $placeholder ?: trans('admin.label.time'),
            display: $display,
            extraMsg: $extraMsg,
            hint: $hint,
            default_value: $default_value,
            format: 'H:i',
            cssClass: 'timepicker',
            validation: $validation,
        );

        $this->type = FormInputType::TIME->value;
    }

    protected function setValidation(): void
    {
        if (empty($this->validation)) {
            $this->validation = ($this->required) ? ['required', 'date_format:H:i'] : ['nullable', 'date_format:H:i'];
        }
    }
}
