<?php

namespace App\eraCms\Api\Admin\V1;

use App\eraCms\Admin\Dictionary\SearchFieldType;
use App\eraCms\Api\Support\UnsupportedQueryParameterException;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;

/**
 * Translate JSON:API filters and sorts into the admin list request format.
 * Reject unknown and unreadable fields identically so query parameters cannot
 * reveal attributes the operator may not read.
 */
class SearchRequestTranslator
{
    /** @var array<int, ReadableFields> Keyed by the model instance, so the fieldspec is read once per model. */
    private array $readable = [];

    public function __construct(private AdminSectionConfig $config, private Model $model) {}

    /**
     * @throws UnsupportedQueryParameterException
     */
    public function translate(Request $request): Request
    {
        return new Request([...$this->filters($request), ...$this->ordering($request)]);
    }

    /**
     * @return array<string, string>
     */
    private function filters(Request $request): array
    {
        if (! $request->has('filter')) {
            return [];
        }

        $filters = $request->input('filter');
        if (! is_array($filters)) {
            throw new UnsupportedQueryParameterException('filter');
        }

        $searchable = $this->config->searchableFields();

        $parameters = [];
        foreach ($filters as $key => $value) {
            $field = $searchable->get((string) $key);
            if (! is_string($value) || ! is_array($field) || ! $this->isFilterable((string) $key, $field)
                || ($value !== '' && ! SearchFieldType::fromField($field)->acceptsValue($value))) {
                throw new UnsupportedQueryParameterException('filter['.$key.']');
            }

            $parameters[(string) $key] = $value;
        }

        return $parameters;
    }

    /**
     * The Search Fields the operator may filter on, keyed by their `filter[<key>]`
     * name: what `translate()` accepts, and what the Admin API documentation lists.
     * A field whose `type` is not a `SearchFieldType` is left out, so one
     * misconfigured field does not take the whole documentation down.
     *
     * @return array<string, array<string, mixed>>
     */
    public function filterableFields(): array
    {
        return $this->config->searchableFields()
            ->filter(fn (mixed $field, int|string $key): bool => is_array($field)
                && SearchFieldType::tryFrom((string) ($field['type'] ?? '')) !== null
                && $this->isFilterable((string) $key, $field))
            ->mapWithKeys(fn (array $field, int|string $key): array => [(string) $key => $field])
            ->all();
    }

    /**
     * @return list<string>
     */
    public function sortableAliases(): array
    {
        return collect($this->config->orderableAliases())
            ->filter(fn (string $column, string $alias): bool => $this->readableFields($this->model)->isReadable($alias)
                && $this->readableFields($this->model)->isReadable($column))
            ->keys()->map(strval(...))->values()->all();
    }

    /**
     * Whether the operator may apply this Search Field: the key and the column
     * `SearchService` will query must both be readable on the model they are read
     * from, and a relation search needs its relation readable. The value is checked
     * apart, since `SearchService` ignores an empty one.
     *
     * @param  array<string, mixed>  $field
     */
    private function isFilterable(string $key, array $field): bool
    {
        $type = SearchFieldType::fromField($field);
        $relation = (string) ($field['relation'] ?? '');
        $queried = $type === SearchFieldType::RELATION ? $this->relatedModel($relation) : $this->model;

        return $queried !== null
            && $this->readableFields($this->model)->isReadable($key)
            && ($type !== SearchFieldType::RELATION || $this->readableFields($this->model)->isRelationReadable($relation))
            && $this->readableFields($queried)->isReadable($type->queriedColumn($key, $field));
    }

    /**
     * @return array{orderBy?: list<string>, orderType?: list<'asc'|'desc'>}
     */
    private function ordering(Request $request): array
    {
        if (! $request->filled('sort')) {
            return [];
        }

        $sort = $request->input('sort');
        if (! is_string($sort)) {
            throw new UnsupportedQueryParameterException('sort');
        }

        $orderable = $this->sortableAliases();

        $aliases = [];
        $directions = [];
        foreach (explode(',', $sort) as $criterion) {
            $criterion = trim($criterion);
            $descending = str_starts_with($criterion, '-');
            $alias = $descending ? substr($criterion, 1) : $criterion;

            if (! in_array($alias, $orderable, true)) {
                throw new UnsupportedQueryParameterException('sort');
            }

            $aliases[] = $alias;
            $directions[] = $descending ? 'desc' : 'asc';
        }

        return ['orderBy' => $aliases, 'orderType' => $directions];
    }

    private function relatedModel(string $relation): ?Model
    {
        if ($relation === '' || ! method_exists($this->model, $relation)) {
            return null;
        }

        $related = $this->model->{$relation}();

        return $related instanceof Relation ? $related->getRelated() : null;
    }

    /**
     * The section's `api_hidden` applies to the section model only: a related model is read outside its section.
     */
    private function readableFields(Model $model): ReadableFields
    {
        return $this->readable[spl_object_id($model)] ??= new ReadableFields(
            $model,
            $model === $this->model ? $this->config->apiHidden() : [],
        );
    }
}
