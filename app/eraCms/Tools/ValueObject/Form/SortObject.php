<?php

namespace App\eraCms\Tools\ValueObject\Form;

class SortObject extends NumberObject
{
    public function __construct(bool $required = false)
    {
        $cssClass = (string) config('eraCms.admin.option.sort.form-class');

        parent::__construct(
            required: $required,
            cssClassElement: $cssClass,
            cssClassElementModal: $cssClass,
            validation: ['nullable', 'integer', 'min:0'],
        );
    }
}
