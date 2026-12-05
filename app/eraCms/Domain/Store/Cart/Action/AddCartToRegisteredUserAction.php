<?php

namespace App\eraCms\Domain\Store\Cart\Action;

use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\eraCms\Domain\Store\Facades\StoreHelper;

class AddCartToRegisteredUserAction
{
    public function handle($user): void
    {
        if (StoreFeatures::isStoreEnabled()) {
            $cart = StoreHelper::getSessionCart();
            if ($cart) {
                $cart->user()->associate($user);
                $cart->save();
                StoreHelper::setSessionCart($cart);
            }
        }
    }
}
