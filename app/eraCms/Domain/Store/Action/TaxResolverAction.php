<?php

namespace App\eraCms\Domain\Store\Action;

use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\eraCms\Domain\Store\TaxRules\FlatTax;
use App\eraCms\Domain\Store\TaxRules\TaxByCountry;
use App\Models\Cart;

class TaxResolverAction
{
    public function __construct(protected Cart $cart) {}

    /**
     * Resolve cart tax in store currency; return zero when disabled and null when the tax is not yet known.
     */
    public function resolveTax(float $taxableAmount): float|int|null
    {
        if (StoreFeatures::shopHasTax()) {
            $provider = config('eraCms.store.vat.provider');

            return match ($provider) {
                'by_country' => new TaxByCountry()->calculate($this->cart, $taxableAmount),
                default => new FlatTax()->calculate($this->cart, $taxableAmount),
            };
        }

        return 0;
    }
}
