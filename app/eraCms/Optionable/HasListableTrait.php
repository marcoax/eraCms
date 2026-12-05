<?php

namespace App\eraCms\Optionable;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use LogicException;
use ReflectionClass;

trait HasListableTrait
{
    public function listableConfig(): Listable
    {
        $attribute = new ReflectionClass($this)->getAttributes(Listable::class)[0] ?? null;

        if (! $attribute) {
            throw new LogicException(static::class.' uses HasListableTrait without the #[Listable] attribute.');
        }

        return $attribute->newInstance();
    }

    /**
     * Selects the key and label columns, plus the primary key that translated labels are loaded by.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeList(Builder $query): Builder
    {
        $listable = $this->listableConfig();

        return $query->select(array_unique([$this->getKeyName(), $listable->key, $listable->label]))
            ->when($listable->active, fn (Builder $query) => $query->where($listable->active, 1))
            ->orderBy($listable->sort);
    }

    /**
     * The listable label accessor. Reads through getAttribute() so a translated label resolves its translation.
     *
     * @return Attribute<mixed, never>
     */
    protected function labelListable(): Attribute
    {
        return new Attribute(
            get: fn () => $this->getAttribute($this->listableConfig()->label)
        );
    }

    /**
     * @return Attribute<mixed, never>
     */
    protected function idListable(): Attribute
    {
        return new Attribute(
            get: fn () => $this->getAttribute($this->listableConfig()->key)
        );
    }
}
