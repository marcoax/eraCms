<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use Carbon\Carbon;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;

class DateComponent extends InputComponent
{
    public function render($key, $value, $locale = ''): \Illuminate\Contracts\View\View|Factory|View
    {
        return view('admin.inputs.input', [
            'properties' => $this->datePickerProperties(),
            'key' => $key,
            'value' => $this->getFormattedDate($value),
        ]);
    }

    public function getFormattedDate($date): string
    {
        return $date ? Carbon::parse($date)->format((string) data_get($this->property, 'format', 'd-m-Y')) : '';
    }
}
