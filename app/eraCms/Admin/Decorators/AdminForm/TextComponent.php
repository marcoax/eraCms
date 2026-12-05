<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class TextComponent extends InputComponent
{
    public function render($key, $value, $locale = ''): View|Factory|\Illuminate\View\View
    {
        $height = 'height:'.data_get($this->property, 'h', '300').'px';
        $this->extra_field_properties();

        return view('admin.inputs.textarea', ['properties' => $this->field_properties(), 'key' => $key, 'value' => $value, 'control' => $this->controlAttributes()]);

    }
}
