<?php

namespace App\eraCms\Searchable;

use App\eraCms\Admin\Dictionary\SearchFieldType;
use App\eraCms\Domain\Admin\AdminListOrder;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SearchService
{
    private Builder $objBuilder;

    private Request $request;

    private AdminListOrder $order;

    public function __construct(protected $model, protected AdminSectionConfig $section, private bool $preserveUntranslated = false)
    {
        $this->objBuilder = $this->model::query();
    }

    public function handle(Request $request): Builder
    {
        $this->request = $request;
        $this->order = AdminListOrder::resolve($this->section, $request);

        $this->buildQuery();

        return $this->objBuilder;
    }

    /**
     * The steps run in this order: the join selects the main table only when no configured select came first.
     */
    private function buildQuery(): void
    {
        $this->addSelect();
        $this->selectSub();
        $this->joinable();
        $this->whereFilter();
        $this->searchFilter();
        $this->orderFilter();
        $this->withCount();
        $this->withRelation();
    }

    private function mainTableSelect(): void
    {
        if (is_null($this->objBuilder->getQuery()->columns)) {
            $this->objBuilder->select($this->model->getTable().'.*');
        }
    }

    private function addSelect(): void
    {
        $columns = $this->section->additionalSelect();

        if ($columns) {
            $this->objBuilder->addSelect($columns);
        }
    }

    private function selectSub(): void
    {
        $subquery = $this->section->selectSubquery();

        if ($subquery) {
            $this->objBuilder->selectSub($subquery['query'], $subquery['field']);
        }
    }

    private function withRelation(): void
    {
        $relations = (new WithRelationService($this->section))->handle('relation');

        if (! empty($relations)) {
            $this->objBuilder->with($relations);
        }
    }

    private function withCount(): void
    {
        $relations = $this->section->relationCounts();

        if ($relations) {
            $this->objBuilder->withCount($relations);
        }
    }

    private function searchFilter(): void
    {
        $fields = $this->section->searchableFields();
        $dateRangeBounds = $this->dateRangeBounds($fields);

        foreach ($fields as $key => $field) {
            if (! $this->request->filled($key)) {
                continue;
            }

            $value = $this->request->$key;

            if ($this->isTranslatableField($key)) {
                $this->objBuilder->whereTranslationLike($key, '%'.$value.'%');

                continue;
            }

            SearchFieldType::fromField($field)->applyTo($this->objBuilder, $key, $field, $value, $dateRangeBounds);
        }
    }

    /**
     * @param  Collection<string, mixed>  $fields
     * @return array{from_date: mixed, to_date: mixed}|null
     */
    private function dateRangeBounds(Collection $fields): ?array
    {
        foreach (['from_date', 'to_date'] as $key) {
            if (data_get($fields->get($key), 'type') !== SearchFieldType::DATE_RANGE->value
                || ! $this->request->filled($key) || $this->isTranslatableField($key)) {
                return null;
            }
        }

        return ['from_date' => $this->request->input('from_date'), 'to_date' => $this->request->input('to_date')];
    }

    private function whereFilter(): void
    {
        $filter = $this->section->whereFilter();

        if ($filter) {
            $this->objBuilder->whereRaw($filter);
        }
    }

    /**
     * Every column is applied through the query builder, which quotes it. The
     * clause is never assembled from strings, so no request value can reach the
     * database as SQL.
     *
     * The first translated column joins the translations table as `t`; every
     * further translated column orders on that same join, since a second join
     * under the same alias is an SQL error.
     *
     * A qualified primary-key tie-breaker keeps paginated lists and lazy scans in the same stable order.
     */
    private function orderFilter(): void
    {
        $translationsJoined = false;

        foreach ($this->order->sorts as ['column' => $column, 'direction' => $direction]) {
            if ($this->isTranslatableField($column)) {
                if ($translationsJoined) {
                    $this->objBuilder->orderBy('t.'.$column, $direction);

                    continue;
                }

                if ($this->preserveUntranslated) {
                    $this->mainTableSelect();
                    $this->objBuilder->leftJoin($this->model->getTranslationsTableName().' as t', function (JoinClause $join): void {
                        $join->on('t.'.$this->model->getRelationKey(), '=', $this->model->getQualifiedKeyName())
                            ->where('t.'.$this->model->getLocaleKey(), '=', app()->getLocale());
                    })->orderBy('t.'.$column, $direction);
                } else {
                    $this->objBuilder->scopes([
                        'translationOrderable' => [$column, $direction, app()->getLocale()],
                    ]);
                }
                $translationsJoined = true;

                continue;
            }

            $this->objBuilder->orderBy($column, $direction);
        }

        $this->objBuilder->orderBy($this->model->getQualifiedKeyName());
    }

    private function joinable(): void
    {
        $joinTable = $this->section->joinTable();

        if ($joinTable) {

            $foreignJoinKey = $joinTable.'.'.$this->section->joinForeignKey();
            $localJoinKey = $this->model->getTable().'.'.$this->section->joinLocalKey();

            $this->objBuilder->leftJoin(
                $joinTable,
                $foreignJoinKey,
                '=',
                $localJoinKey
            );

            $this->mainTableSelect();

            $joinFields = $this->section->joinFields();
            if ($joinFields) {
                $this->objBuilder->addSelect($joinFields);
            }
        }
    }

    protected function isTranslatableField($key): bool
    {
        if (property_exists($this->model, 'translatedAttributes') && in_array($key, $this->model->translatedAttributes)) {
            return true;
        }

        return false;
    }
}
