<?php

namespace App\eraCms\Admin\Requests;

use App\eraCms\Tools\Media\MediaUploadConstraints;
use Illuminate\Foundation\Http\FormRequest;

class StoreTinyMceMediaRequest extends FormRequest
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
            'file' => ['required', ...MediaUploadConstraints::images()->validationRules()],
        ];
    }
}
