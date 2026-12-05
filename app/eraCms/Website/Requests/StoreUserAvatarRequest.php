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
     * uploaded file. `Request::all()` merges input over files, so the metadata string would
     * shadow the file and fail every file rule. Files must win here.
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return array_replace($this->all(), $this->allFiles());
    }
}
