<?php

namespace App\eraCms\Admin\Helpers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Arr;

trait HasModelReplicator
{
    public function duplicateModel(Model $model): Model
    {
        $uniqueFields = $this->getCloneExemptAttributes($model);
        $clone = $model->replicate($uniqueFields);
        $clone->save();
        $this->cloneRelations($model, $clone, $uniqueFields);

        return $clone;
    }

    protected function cloneRelations(Model $model, Model $clone, array $uniqueFields): void
    {
        $cloneable_relations = collect(data_get($model, 'cloneable_relations', []));
        if ($cloneable_relations->isEmpty()) {
            return;
        }

        foreach ($cloneable_relations as $relation_name) {
            if ($model->$relation_name) {
                $relation = call_user_func([$model, $relation_name]);
                if ($relation instanceof BelongsToMany) {
                    $this->duplicatePivotedRelation($relation, $relation_name, $clone);
                } else {
                    $this->duplicateDirectRelation($model, $relation, $relation_name, $clone, $uniqueFields);
                }
            }
        }
    }

    protected function getCloneExemptAttributes(Model $model): array
    {
        $defaults = [
            $model->getKeyName(),
            $model->getCreatedAtColumn(),
            $model->getUpdatedAtColumn(),
        ];

        if (! isset($model->clone_exempt_attributes)) {
            return $defaults;
        }

        return array_filter(array_merge($defaults, $model->clone_exempt_attributes));
    }

    /**
     * @return array|mixed
     */
    protected function resolvePrimaryKey(Model $model, string $relation): mixed
    {
        return data_get($model, 'clone_foreigns_keys.'.$relation, $model->getForeignKey());
    }

    protected function duplicateDirectRelation(Model $model, mixed $relation, string $relation_name, Model $clone, array $uniqueFields): void
    {
        $relation->get()->each(function ($foreign) use ($model, $clone, $relation_name, $uniqueFields) {
            $foreign_key = $this->resolvePrimaryKey($model, $relation_name);
            $cloned_relation = $foreign->replicate($uniqueFields);
            $cloned_relation->$foreign_key = $clone->getKey();
            $cloned_relation->save();
        });
    }

    protected function duplicatePivotedRelation(BelongsToMany $relation, string $relation_name, Model $clone): void
    {
        $relation->get()->each(function ($foreign) use ($clone, $relation_name) {
            $pivot = $foreign->getRelation('pivot');

            if (! $pivot instanceof Pivot) {
                return;
            }

            $pivot_attributes = Arr::except($pivot->getAttributes(), [
                $pivot->getRelatedKey(),
                $pivot->getForeignKey(),
                $pivot->getCreatedAtColumn(),
                $pivot->getUpdatedAtColumn(),
            ]);
            $clone->$relation_name()->attach($foreign, $pivot_attributes);
        });
    }
}
