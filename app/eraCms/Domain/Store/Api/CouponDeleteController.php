<?php

namespace App\eraCms\Domain\Store\Api;

use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\Resources\CartResource;

class CouponDeleteController extends StoreAPIController
{
    public function __invoke()
    {
        $cart = StoreHelper::getSessionCart();
        if ($cart) {
            $cart->removeDiscount();
            $message = [
                'text' => __('store.order.discount.coupon_deleted'),
                'type' => 'success',
            ];

            return $this->setData(['cart' => new CartResource($cart)])->responseWithSuccess($message);
        }

        return $this->responseWithNotFound();
    }
}
