<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use Carbon\Carbon;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class TimeComponent extends InputComponent
{
    public function render($key, $value, $locale = ''): View|Factory|\Illuminate\View\View
    {
        return view('admin.inputs.input', [
            'properties' => $this->datePickerProperties(),
            'key' => $key,
            'value' => $this->getFormattedTime($value),
        ]);
    }

    /**
     * MySQL returns a `TIME` column as `H:i:s`; the field is typed and validated as `H:i`.
     */
    public function getFormattedTime($time): string
    {
        return $time ? Carbon::parse($time)->format('H:i') : '';
    }
}
