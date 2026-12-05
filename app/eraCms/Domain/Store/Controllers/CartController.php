<?php

namespace App\eraCms\Domain\Store\Controllers;

use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\Resources\CartResource;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class CartController extends Controller
{
    public function __invoke(): View
    {
        $sessionCart = StoreHelper::getSessionCart();
        if ($sessionCart) {
            $cart = new CartResource($sessionCart);

            return view('eracms_store::cart.detail', compact('cart'));
        }

        return view('eracms_store::cart.detail');
    }
}
