<?php

namespace App\eraCms\Domain\Product\Service\Filters;

class FilterByCategory
{
    public function __construct(private $category) {}

    public function __invoke($query)
    {
        return $query->when(
            $this->category,
            fn ($q) => $q->where('category_id', $this->category)
        );
    }
}
