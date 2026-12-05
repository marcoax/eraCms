<?php

namespace App\eraCms\Admin\Requests;

use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentSize;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceholderContentFormRequest extends FormRequest
{
    public function authorize(): true
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'section' => ['required', 'string'],
            'size' => ['required', Rule::enum(PlaceholderContentSize::class)],
            'values' => ['sometimes', 'array'],
            'values.*' => ['nullable', 'string'],
        ];
    }
}
