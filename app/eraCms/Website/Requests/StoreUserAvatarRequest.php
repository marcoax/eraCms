<?php

namespace App\eraCms\Website\Requests;

use App\eraCms\Tools\Media\MediaUploadConstraints;
use Illuminate\Foundation\Http\FormRequest;

class StoreUserAvatarRequest extends FormRequest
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
            'avatar' => ['required', ...MediaUploadConstraints::avatar()->validationRules()],
        ];
    }

    /**
     * FilePond posts the crop/resize metadata as a text field named `avatar` alongside the
     * uploaded file, and Laravel rejects a text value that collides with a file. The metadata
     * is not used, so it is dropped when the file is there.
     */
    protected function prepareForValidation(): void
    {
        if ($this->hasFile('avatar')) {
            $this->getInputSource()->remove('avatar');
        }
    }
}
