<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use App\eraCms\Admin\Dictionary\FormInputType;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class IntegerComponent extends InputComponent
{
    public function render($key, $value, $locale = ''): View|Factory|\Illuminate\View\View
    {
        $this->property['extra_field_properties'] = [
            'min' => data_get($this->property, 'min'),
            'max' => data_get($this->property, 'max'),
            'step' => data_get($this->property, 'step', 1),
        ];

        return new InputComponent($this->property, $this->model)->setType(FormInputType::NUMBER)->render($key, strip_tags($value, '<br>'), $locale);
    }
}
