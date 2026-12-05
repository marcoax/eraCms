<?php

namespace App\eraCms\Domain\Product\Traits;

use App\Models\SpecialPrice;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Auth;

trait HasCustomerPrice
{
    /** @return Attribute<float, never> */
    protected function customerPrice(): Attribute
    {
        return new Attribute(
            get: function (mixed $value, array $attributes): float {
                $listCode = Auth::user()?->list_code;
                $code = $attributes['code'] ?? null;
                if ($listCode && $code) {
                    $cacheKey = 'store.customer_prices.'.$listCode;
                    $request = request();
                    if (! $request->attributes->has($cacheKey)) {
                        $request->attributes->set($cacheKey, SpecialPrice::where('list_code', $listCode)->pluck('price', 'product_code')->all());
                    }
                    $prices = $request->attributes->get($cacheKey);
                    if (isset($prices[$code])) {
                        return (float) $prices[$code];
                    }
                }

                return (float) ($attributes['price'] ?? 0);
            },
        )->shouldCache();
    }
}
