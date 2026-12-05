<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class BooleanComponent extends InputComponent
{
    public function render($key, $value, $locale = ''): View|Factory|\Illuminate\View\View
    {
        if (data_get($this->property, 'switch')) {
            return view('admin.inputs.switch', ['key' => $key, 'value' => $value, 'properties' => $this->property]);
        }

        return new CheckBox($this->property, $this->model)->render($value, $key);
    }
}
