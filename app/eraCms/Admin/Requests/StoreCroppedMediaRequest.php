<?php

namespace App\eraCms\Admin\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCroppedMediaRequest extends FormRequest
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
            'image' => ['required', 'string'],
            'filename' => ['required', 'string'],
            'myImgType' => ['nullable', 'integer'],
        ];
    }
}
