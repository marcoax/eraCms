<?php

namespace App\eraCms\Admin\Requests;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\UploadDestination;
use App\eraCms\Admin\Requests\Concerns\BuildsFieldSpecRules;
use App\eraCms\Tools\PasswordRules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

class AdminCrudFormRequest extends FormRequest
{
    use BuildsFieldSpecRules;

    protected array $rules = [];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * A json field arrives as the text typed in the modal: decode it, so its rules validate the array it describes.
     * Text that is not valid JSON stays a string and fails them.
     */
    protected function prepareForValidation(): void
    {
        foreach ($this->getModelObject()->getFieldSpec() as $key => $field) {
            $value = $this->input($key);
            if (data_get($field, 'type') === FormInputType::JSON->value && is_string($value) && json_validate($value)) {
                $this->merge([$key => json_decode($value, true)]);
            }
        }
    }

    public function rules(): array
    {
        $obj = $this->getModelObject();
        foreach ($obj->getFieldspec() as $key => $field) {
            if (
                $this->routeIs('admin.crud.create')
                && data_get($field, 'required')
                && data_get($field, 'type') === FormInputType::PASSWORD->value
            ) {
                $this->addRule($key, PasswordRules::required());

                continue;
            }

            // A server-destination upload was stored by its own endpoint, and the modal
            // posts JSON with no file input: every upload field carries only a filename.
            if (
                UploadDestination::of($field) === UploadDestination::Server
                || in_array(data_get($field, 'type'), [FormInputType::FILEUPLOAD->value, FormInputType::MEDIA->value], true)
            ) {
                $this->addRule($key, UploadDestination::fileNameRules((bool) data_get($field, 'required')));

                continue;
            }

            if (data_get($field, 'validation') != '') {
                $this->handleValidationRules($field['validation'], $key);
            } elseif (data_get($field, 'required') && in_array($key, $obj->getFillable())) {
                $this->addRule($key);
            }
        }

        if ($obj instanceof Model && $obj instanceof HasFieldSpec) {
            $this->addRelationOptionRules($obj);
        }

        return $this->rules;
    }

    public function getModelObject(): mixed
    {
        return getModelFromString((string) $this->route('model'));
    }
}
