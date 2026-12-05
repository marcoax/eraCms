<?php

namespace App\eraCms\Domain\Product\Repositories\ProductAttributeGroup;

use App\Models\ProductAttributeGroup;
use Illuminate\Support\Collection;

class EloquentProductAttributeGroupRepository implements ProductAttributeGroupRepositoryInterface
{
    public function all(): Collection
    {
        return ProductAttributeGroup::with('values')->orderBy('sort')->get();
    }

    /**
     * @param  array  $ids:  The array of IDs to extract
     */
    public function whereIn(array $ids): Collection
    {
        return ProductAttributeGroup::with('type')
            ->whereIn('id', $ids)
            ->orderBy('sort')
            ->get();
    }
}
