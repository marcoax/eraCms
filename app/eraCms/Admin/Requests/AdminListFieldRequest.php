<?php

namespace App\eraCms\Admin\Requests;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\ListFieldType;
use App\eraCms\Admin\Dictionary\UploadDestination;
use App\eraCms\Admin\FormProcessing\AdminFormWriteContext;
use App\eraCms\Admin\Requests\Concerns\BuildsFieldSpecRules;
use App\eraCms\Domain\Admin\AdminSectionContext;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

class AdminListFieldRequest extends FormRequest
{
    use BuildsFieldSpecRules;

    /**
     * @var array<int, string>
     */
    private const UPLOAD_TYPES = [
        FormInputType::FILEUPLOAD->value,
        FormInputType::MEDIA->value,
        FormInputType::FILEMANAGER->value,
    ];

    protected array $rules = [];

    public function authorize(): true
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $field = $this->string('field')->toString();
        $attribute = $this->submittedField()['attribute'];
        $isWritable = in_array($attribute, $this->writableFields(), true);
        $fieldRules = ['field' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($isWritable): void {
            if (! $isWritable) {
                $fail('validation.in')->translate();
            }
        }]];

        if (! $isWritable) {
            return $fieldRules;
        }

        if ($field === '') {
            return $fieldRules;
        }

        $spec = data_get($this->fieldSpec(), $attribute);
        $validation = data_get($spec, 'validation');

        // A server-destination upload is written only by its own endpoint: inline it takes a name, never a file.
        if (UploadDestination::of(is_array($spec) ? $spec : null) === UploadDestination::Server) {
            return [...$fieldRules, 'value' => UploadDestination::fileNameRules(required: false)];
        }

        // Upload fields carry a file name inline, never the file their rules describe,
        // and clearing one submits an empty value on purpose.
        if (blank($validation) || in_array(data_get($spec, 'type'), self::UPLOAD_TYPES, true)) {
            return $fieldRules;
        }

        $this->handleValidationRules($validation, $attribute);

        return [...$fieldRules, 'value' => $this->rules[$attribute] ?? []];
    }

    /**
     * Name the attribute after the edited column, so the message names the field
     * the admin sees rather than the `value` parameter it travels in.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $field = $this->string('field')->toString();
        $label = data_get($this->fieldSpec(), $this->submittedField()['attribute'].'.label');

        return ['value' => is_string($label) && $label !== '' ? $label : $field];
    }

    public function getModelObject(): mixed
    {
        return $this->section()?->model();
    }

    /**
     * The record the value is written to: the row's own, or the related one an
     * editable boolean column names through its `relation` (an order's payment).
     */
    public function target(): Model
    {
        $section = $this->section();
        abort_if($section === null, 404);

        $record = $section->findOrFail((string) $this->route('id'));
        $relation = data_get($this->relationColumn(), 'relation');

        if (! is_string($relation)) {
            return $record;
        }

        $related = $record->{$relation};
        abort_unless($related instanceof Model, 404);

        return $related;
    }

    /**
     * The attribute and locale the submitted `field` writes, resolved as the admin form
     * resolves its own keys: the bare name of a translated field is its default locale.
     *
     * @return array{attribute: string, locale: string|null}
     */
    public function submittedField(): array
    {
        $field = $this->string('field')->toString();
        $model = $this->section()?->model();

        return $model === null
            ? ['attribute' => $field, 'locale' => null]
            : AdminFormWriteContext::for($this, $model)->resolveSubmittedKey($field);
    }

    /**
     * @return array<string, mixed>
     */
    private function fieldSpec(): array
    {
        $model = $this->getModelObject();

        return is_object($model) ? (array) $model->getFieldSpec() : [];
    }

    private function section(): ?AdminSectionContext
    {
        return AdminSectionContext::fromRoute($this);
    }

    /**
     * The fields of the field spec, and those of the list's editable columns: the
     * list may edit a column the form does not show (a location's coordinates).
     *
     * @return array<int, string>
     */
    private function writableFields(): array
    {
        $columns = $this->editableColumns()->pluck('field')->filter(fn (mixed $field): bool => is_string($field));

        return [...array_map('strval', array_keys($this->fieldSpec())), ...$columns->values()->all()];
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private function relationColumn(): ?array
    {
        return $this->editableColumns()->first(fn (array $column): bool => data_get($column, 'type') === ListFieldType::BOOLEAN->value
            && is_string(data_get($column, 'relation'))
            && data_get($column, 'field') === $this->string('field')->toString());
    }

    /**
     * @return Collection<int|string, array<array-key, mixed>>
     */
    private function editableColumns(): Collection
    {
        $columns = $this->section()?->config->columns() ?? collect();

        return $columns
            ->filter(fn (mixed $column): bool => is_array($column))
            ->filter(fn (array $column): bool => data_get($column, 'editable') || data_get($column, 'type') === ListFieldType::EDITABLE->value);
    }
}
