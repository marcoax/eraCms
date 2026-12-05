<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use App\eraCms\Admin\Dictionary\FormInputType;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class NumberComponent extends InputComponent
{
    public function render($key, $value, $locale = ''): View|Factory|\Illuminate\View\View
    {
        $this->property['extra_field_properties'] = [
            'min' => $this->property['numberStepper']->min,
            'max' => $this->property['numberStepper']->max,
            'step' => $this->property['numberStepper']->step ?? 1,
        ];

        return new InputComponent($this->property, $this->model)->setType(FormInputType::NUMBER)->render($key, strip_tags($value, '<br>'), $locale);
    }
}
