<?php

namespace App\eraCms\Website\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AjaxFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array
     */
    public function rules()
    {
        $model_name = array_last($this::segments());

        return config('eraCms.website.form_validation.'.$model_name);
    }
}
