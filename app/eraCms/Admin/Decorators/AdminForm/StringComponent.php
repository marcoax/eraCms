<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use App\eraCms\Admin\Dictionary\FormInputType;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class StringComponent extends InputComponent
{
    public function render($key, $value, $locale = ''): View|Factory|\Illuminate\View\View
    {
        return new InputComponent($this->property, $this->model)->setType(FormInputType::TEXT)->render($key, strip_tags($value, '<br>'), $locale);
    }
}
