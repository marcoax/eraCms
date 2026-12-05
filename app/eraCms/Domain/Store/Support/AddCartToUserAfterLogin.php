<?php

namespace App\eraCms\Domain\Store\Support;

use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\eraCms\Domain\Store\Facades\StoreHelper;

trait AddCartToUserAfterLogin
{
    public function addCartToLoggedUser($user)
    {
        request()->session()->regenerate();

        if (StoreFeatures::isStoreEnabled()) {
            $cart = StoreHelper::getSessionCart();
            if ($cart) {
                $cart->user()->associate($user);
                $cart->save();
            } else {
                $cart = StoreHelper::getUserCart();
            }
            if ($cart) {
                StoreHelper::setSessionCart($cart);
            }
        }
    }
}
