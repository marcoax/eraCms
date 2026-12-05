<?php

namespace App\eraCms\Middleware;

use App\eraCms\Domain\Store\Features;
use Closure;
use Illuminate\Http\Request;

/**
 * The combinations routes answer 404 while `eraCms.store.advanced_product` is off,
 * the same Features::hasAdvancedProduct() check that hides the product's Combinations tab.
 */
class AdvancedProductEnabled
{
    public function handle(Request $request, Closure $next): mixed
    {
        abort_unless(Features::hasAdvancedProduct(), 404);

        return $next($request);
    }
}
