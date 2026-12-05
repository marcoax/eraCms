<?php

namespace App\eraCms\Domain\Store\Api;

use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\Website\Requests\AjaxFormRequest;
use App\Models\Discount;

class CouponValidateController extends StoreAPIController
{
    public mixed $error = '';

    public function __invoke(AjaxFormRequest $request)
    {
        $discount = Discount::getByCode($request->code)->first();
        $cart = StoreHelper::getSessionCart();

        if (optional($discount)->checkDiscount() && $cart) {
            $cart->addDiscount($request->code);
            $message = sprintf(__('store.order.discount.valid'), $discount->label);

            return $this->responseWithSuccess($message);
        }

        $msg = __('store.order.discount.invalid');

        return $this->responseWithError($msg);
    }
}
