<?php

namespace App\eraCms\Domain\Product\Service\Filters;

class FilterByPrice
{
    public function __construct(private ?float $price) {}

    public function __invoke($query)
    {
        $query->when($this->price > 0,
            fn ($q) => $q->where('price', '>=', $this->price)
        );
    }
}
