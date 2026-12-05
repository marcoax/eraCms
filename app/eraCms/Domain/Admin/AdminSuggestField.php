<?php

namespace App\eraCms\Domain\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A `suggest` field of an admin section, resolved against the list configuration.
 *
 * The remote suggest endpoint used to take the model, the columns and a raw SQL
 * where clause from the query string. It takes the section and the field name
 * instead, and reads everything else from `config/eraCms/admin/list.php`: what
 * the client asks for is which configured field it is completing, never what to
 * query. The configured filter is a set of `column => value` pairs the builder
 * binds, so not even the configuration carries a SQL fragment any more.
 */
final readonly class AdminSuggestField
{
    /**
     * @param  array<int, string>  $searchFields
     * @param  array<string, scalar|null>  $filters
     */
    private function __construct(
        public Model $model,
        public string $valueField,
        public string $captionField,
        public array $searchFields,
        public array $filters,
    ) {}

    /**
     * @throws ValidationException When the section does not declare the field.
     */
    public static function resolve(string $section, string $field): ?self
    {
        $context = AdminSectionContext::forSection($section);

        if ($context === null) {
            return null;
        }

        $fields = $context->config->configuredSearchableFields();

        Validator::make(['field' => $field], [
            'field' => ['required', Rule::in(array_keys($fields))],
        ])->validate();

        $config = $context->config->searchableFields()->get($field);

        if (! is_array($config) || data_get($config, 'type') !== 'suggest') {
            return null;
        }

        $model = getModelFromString((string) data_get($config, 'model', $context->modelName()));
        $valueField = (string) data_get($config, 'value', $model->getKeyName());
        $captionField = (string) data_get($config, 'caption', '');

        if ($captionField === '' || self::isHidden($model, $valueField) || self::isHidden($model, $captionField)) {
            return null;
        }

        return new self(
            model: $model,
            valueField: $valueField,
            captionField: $captionField,
            searchFields: self::searchFields($config, $captionField),
            filters: self::filters($config),
        );
    }

    public function isTranslatableCaption(): bool
    {
        return property_exists($this->model, 'translatedAttributes')
            && in_array($this->captionField, $this->model->translatedAttributes, true);
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<int, string>
     */
    private static function searchFields(array $config, string $captionField): array
    {
        $fields = data_get($config, 'searchFields', []);
        $fields = array_values(array_filter(array_map('strval', (array) $fields)));

        return $fields === [] ? [$captionField] : $fields;
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, scalar|null>
     */
    private static function filters(array $config): array
    {
        $filters = data_get($config, 'filter', []);

        if (! is_array($filters)) {
            return [];
        }

        return array_filter(
            $filters,
            fn (mixed $value, mixed $column): bool => is_string($column) && (is_scalar($value) || $value === null),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    private static function isHidden(Model $model, string $attribute): bool
    {
        return in_array($attribute, $model->getHidden(), true);
    }
}
