<?php

namespace App\eraCms\Domain\Product\Service\Filters;

/**
 * Pipeline step: keeps only products currently on sale.
 *
 * The flag arrives from the query string as the literal string 'true',
 * so the comparison is intentionally a string match.
 */
class FilterOnSale
{
    public function __construct(private ?string $onSale) {}

    public function __invoke($query)
    {
        return $query->when(
            $this->onSale === 'true',
            fn ($q) => $q->where('on_sale', 1)
        );
    }
}
