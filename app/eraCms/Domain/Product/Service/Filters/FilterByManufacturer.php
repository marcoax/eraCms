<?php

namespace App\eraCms\Domain\Product\Service\Filters;

class FilterByManufacturer
{
    public function __construct(private ?string $manufacturer) {}

    public function __invoke($query)
    {
        return $query->when(
            $this->manufacturer,
            fn ($q) => $q->where('manufacturer_code', $this->manufacturer)
        );
    }
}
