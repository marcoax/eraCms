<?php

namespace App\eraCms\Admin\Decorators;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class AdminDecorator
{
    /** @var array<string, mixed> */
    protected array $property;

    protected string $html;

    protected Model $model;

    /**
     * @return mixed
     */
    public function render()
    {
        return $this->html;
    }

    /**
     * @param  array<string, mixed>  $property
     * @return Collection<int, Model>
     */
    public function getRelation(array $property): Collection
    {
        $this->property = $property;
        $relationModel = getModelFromString($this->property['model']);
        $model = new $relationModel;
        $orderField = (isset($this->property['order_field'])) ? $this->property['order_field'] : $this->property['label_key'];
        $order = 'asc';

        $query = $model::select();
        $this->addFilters($query)->addQueryScope($query);

        return $query->orderBy($orderField, $order)->get();
    }

    /**
     * @param  array<string, mixed>  $property
     */
    public function getSelectRelationItem(array $property, int|string $item_id = ''): Model|false|null
    {
        $this->property = $property;
        if ($item_id) {
            $relationModel = getModelFromString($this->property['model']);

            return $relationModel::find($item_id);
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $property
     */
    public function getSelectRelationItemValue(array $property, int|string $item_id = '', string $field = 'value'): mixed
    {
        if ($item_id) {
            $item = self::getSelectRelationItem($property, $item_id);
            if ($item) {
                return $item->{$field};
            }
        }

        return false;
    }

    /**
     * @param  Builder<Model>  $query
     */
    public function addQueryScope(Builder $query): static
    {
        if (data_get($this->property, 'scopes')) {
            foreach ($this->property['scopes'] as $scope) {
                $query->{$scope}();
            }
        }

        return $this;
    }

    /**
     * @param  Builder<Model>  $query
     */
    public function addFilters(Builder $query): static
    {
        if (data_get($this->property, 'filter')) {
            foreach ($this->property['filter'] as $column => $value) {
                $query->where($column, '=', $value);
            }
        }

        return $this;
    }
}
