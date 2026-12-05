<?php

namespace App\eraCms\Admin\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GeneratorFormRequest extends FormRequest
{
    public const MAX_VALUE_LENGTH = 50;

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
            'section' => ['required', 'string'],
            'field' => ['required', 'string'],
            'value' => ['nullable', 'string', 'max:'.self::MAX_VALUE_LENGTH],
        ];
    }
}
