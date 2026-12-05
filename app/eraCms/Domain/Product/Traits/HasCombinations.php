<?php

namespace App\eraCms\Domain\Product\Traits;

use App\eraCms\Domain\Product\Support\ProductTitle;
use App\Models\ProductAttribute;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait HasCombinations
{
    /**
     * @return BelongsToMany<ProductAttribute, $this>
     */
    public function combinations(): BelongsToMany
    {
        return $this->belongsToMany(ProductAttribute::class)->withTimestamps();
    }

    public function saveCombination($combinations): void
    {
        if (! empty($combinations)) {
            $this->combinations()->sync($combinations);
        } else {
            $this->combinations()->detach();
        }
    }

    public function hasCombinations(): bool
    {
        return (bool) $this->combinations()->count();
    }

    protected function displayLabel(): Attribute
    {
        return new Attribute(
            get: fn ($value) => (string) new ProductTitle($this),
        );
    }

    protected function label(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $this->getCombinationLabel(app()->getLocale())
        );
    }

    /**
     * @return mixed
     */
    public function getCombinationLabel(string $locale)
    {
        return $this->combinations
            ->sortBy('group.sort')
            ->map(fn ($combination) => $combination->getLocalizedLabel($locale))
            ->implode(' - ');
    }

    protected function combinationPath(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $this->getCombinationPath()
        );
    }

    public function getCombinationPath(): mixed
    {
        return $this->combinations->sortBy('group.sort')
            ->map(fn ($combination) => $combination->id)
            ->implode('_');
    }
}
