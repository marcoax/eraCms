<?php

namespace App\eraCms\Website\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WebsiteFormRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize()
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
