<?php

namespace App\eraCms\Api\Admin\V1;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Dictionary\FormInputType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The fields of a model the operator may read through the Admin API:
 * the fieldspec minus the entries denied by `roles`, named in `$hidden` or in the
 * section's `api_hidden`, or secret by type (`hidden`, `password`, a password component).
 *
 * It is the one rule behind what `SectionResource` serializes and what
 * `SearchRequestTranslator` lets a `filter` or `sort` read, so a field the response
 * drops cannot be probed through the query string either.
 *
 * The fieldspec is read once, lazily: a request that filters nothing never pays for it.
 */
final class ReadableFields
{
    public const array RELATION_TYPES = [FormInputType::RELATION->value, FormInputType::RELATION_TREE->value];

    /** @var array<string, array<string, mixed>>|null */
    private ?array $fieldSpec = null;

    /** @var Collection<string, array<string, mixed>>|null */
    private ?Collection $readable = null;

    /**
     * @param  list<string>  $apiHidden  The section's `api_hidden` keys; none for a model read outside its section.
     */
    public function __construct(private Model $model, private array $apiHidden = []) {}

    /**
     * @return Collection<string, array<string, mixed>>
     */
    public function all(): Collection
    {
        $hidden = $this->hidden();

        return $this->readable ??= cmsUserValidateActionRoles($this->fieldSpec())->reject(
            fn (array $field, string $key): bool => in_array($key, $hidden, true)
                || in_array($field['type'] ?? '', ['hidden', 'password'], true)
                || ($field['hidden'] ?? false)
                || data_get($field, 'componentData.type') === 'password'
        );
    }

    /**
     * Whether the operator may read the column. A column the fieldspec does not
     * declare (timestamps, a join column) is readable unless `$hidden` or `api_hidden` names it.
     *
     * The column may come table-qualified from the configuration (`news.published_at`,
     * `article_translations.title`), while `$hidden` and the fieldspec usually name
     * the bare column: both the identifier as written and its bare name are checked,
     * and a denial on either one denies the column.
     */
    public function isReadable(string $column): bool
    {
        foreach (array_unique([$column, Str::afterLast($column, '.')]) as $name) {
            if (in_array($name, $this->hidden(), true)) {
                return false;
            }

            if (array_key_exists($name, $this->fieldSpec()) && ! $this->all()->has($name)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the operator may read the Eloquent relation: false when a relation field
     * of the fieldspec serves it (`relation_name`, or its key) and is not readable, so a
     * relation search cannot probe what the response drops.
     */
    public function isRelationReadable(string $relation): bool
    {
        foreach ($this->fieldSpec() as $key => $field) {
            if ($this->relationName($key, $field) === $relation && ! $this->all()->has($key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The Eloquent relation a relation field serves: its `relation_name`, else its key,
     * else, for a field keyed by a foreign key (`category_id`), the belongsTo on that key.
     * Null when the model has no such relation (`::locale()`, `::template()` store a value).
     * `RelationObject` defaults `relation_name` to '', and the admin form reads a non-empty
     * one as a many-to-many, so a belongsTo field cannot declare it.
     *
     * @param  array<string, mixed>  $field
     */
    public function relationName(string $key, array $field): ?string
    {
        if (! in_array($field['type'] ?? '', self::RELATION_TYPES, true)) {
            return null;
        }

        $declared = ($field['relation_name'] ?? '') !== '' ? $field['relation_name'] : $key;
        if ($this->relation($declared) !== null) {
            return $declared;
        }

        $belongsTo = Str::camel(Str::beforeLast($key, '_id'));
        $relation = str_ends_with($key, '_id') ? $this->relation($belongsTo) : null;

        return $relation instanceof BelongsTo && $relation->getForeignKeyName() === $key ? $belongsTo : null;
    }

    /** @return Relation<Model, Model, mixed>|null */
    private function relation(string $method): ?Relation
    {
        if ($method === '' || ! method_exists($this->model, $method)) {
            return null;
        }

        $relation = $this->model->{$method}();

        return $relation instanceof Relation ? $relation : null;
    }

    /**
     * @return list<string>
     */
    private function hidden(): array
    {
        return [...$this->model->getHidden(), ...$this->apiHidden];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function fieldSpec(): array
    {
        return $this->fieldSpec ??= $this->model instanceof HasFieldSpec ? $this->model->getFieldSpec() : [];
    }
}
