<?php

namespace App\eraCms\Admin\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SuggestFormRequest extends FormRequest
{
    public function authorize(): true
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'q' => ['required', 'string'],
            'section' => ['required', 'string'],
            'field' => ['required', 'string'],
        ];
    }
}
