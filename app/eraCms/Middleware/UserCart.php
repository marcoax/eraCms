<?php

namespace App\eraCms\Middleware;

use App\eraCms\Domain\Store\Facades\StoreHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserCart
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (Auth::user()) {
            $cart = StoreHelper::getUserCart();
            if ($cart) {
                StoreHelper::setSessionCart($cart);
            }
        }

        return $next($request);
    }
}
