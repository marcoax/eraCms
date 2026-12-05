<?php

namespace App\eraCms\Domain\Product\Repositories\ProductAttributeGroup;

use Illuminate\Support\Collection;

interface ProductAttributeGroupRepositoryInterface
{
    public function all(): Collection;

    public function whereIn(array $ids): Collection;
}
