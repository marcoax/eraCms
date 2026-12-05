<?php

namespace App\eraCms\Admin\Requests;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Dictionary\MediaType;
use App\eraCms\Admin\Dictionary\UploadDestination;
use App\eraCms\Admin\Requests\Concerns\BuildsFieldSpecRules;
use App\eraCms\Domain\Admin\AdminSectionContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use InvalidArgumentException;

class AdminFormRequest extends FormRequest
{
    use BuildsFieldSpecRules;

    protected array $rules = [];

    public function authorize(): true
    {
        return true;
    }

    public function rules(): array
    {
        $obj = $this->getModelObject();
        foreach ($obj->getFieldspec() as $key => $field) {
            // A server-destination upload was stored by its own endpoint: the form carries only its name.
            if (UploadDestination::of($field) === UploadDestination::Server) {
                $this->addRule($key, UploadDestination::fileNameRules((bool) data_get($field, 'required')));

                continue;
            }

            if (data_get($field, 'validation') != '' && data_get($field, 'mediaType') != MediaType::Doc->value) {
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
        $context = AdminSectionContext::fromRoute($this);

        if ($context === null) {
            throw new InvalidArgumentException('The route does not target a configured admin section.');
        }

        return $context->model();
    }
}
