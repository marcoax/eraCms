<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class ReadonlyComponent extends InputComponent
{
    public function render($key, $value, $locale = ''): View|Factory|\Illuminate\View\View
    {
        $this->add_field_property('readonly', true);

        return view('admin.inputs.input', ['properties' => $this->field_properties(), 'key' => $key, 'value' => $value]);

    }
}
