<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Tools\ValueObject\NumberStepper;

class NumberObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public ?NumberStepper $numberStepper;

    public bool $required;

    public int $hidden;

    public string $label;

    public string $placeholder;

    public int $display;

    public string $extraMsg;

    public string $hint;

    public string|float|int $default_value;

    public int|float $min;

    public int|float|null $max;

    public int|float $step;

    public string $cssClassElement;

    public string $cssClassElementModal;

    public array $validation;

    public function __construct(

        bool $required = false,
        int $hidden = 0,
        string $label = '',
        string $placeholder = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        string|float|int $default_value = '',
        string $cssClassElement = 'col-span-12 md:col-span-2',
        string $cssClassElementModal = 'col-span-12 md:col-span-2',
        ?NumberStepper $numberStepper = null,
        array $validation = ['nullable', 'numeric']
    ) {

        $this->type = FormInputType::NUMBER->value;
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label ?: trans('admin.label.sort');
        $this->placeholder = $placeholder ?: trans('admin.label.sort');
        $this->display = $display;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
        $this->default_value = $default_value;
        $this->cssClassElement = $cssClassElement;
        $this->cssClassElementModal = $cssClassElementModal;
        $this->numberStepper = $numberStepper ?? new NumberStepper;
        $this->validation = $validation;
    }
}
