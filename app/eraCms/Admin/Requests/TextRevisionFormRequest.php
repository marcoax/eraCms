<?php

namespace App\eraCms\Admin\Requests;

use App\eraCms\Domain\Admin\TextRevision\TextRevisionMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TextRevisionFormRequest extends FormRequest
{
    public function authorize(): true
    {
        return true;
    }

    /**
     * The length of `text` depends on the field: the controller checks it against the section.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'section' => ['required', 'string'],
            'field' => ['required', 'string'],
            'mode' => ['required', Rule::enum(TextRevisionMode::class)],
            'text' => ['required', 'string'],
        ];
    }
}
