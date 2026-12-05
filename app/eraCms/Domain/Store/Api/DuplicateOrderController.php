<?php

namespace App\eraCms\Domain\Store\Api;

use App\eraCms\Domain\Store\Order\Action\OrderDuplicateAction;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class DuplicateOrderController extends StoreAPIController
{
    public function __invoke(Order $order)
    {
        if ($order->isOwnedBy(Auth::user()) && new OrderDuplicateAction(order: $order)->execute()) {
            $message = __('store.order.items_added_to_cart');

            return $this->responseWithSuccess($message);
        }

        return $this->responseWithInvalidData()->apiResponse();
    }
}
