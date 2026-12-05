<?php

namespace App\eraCms\Domain\Store\Api;

use App\eraCms\Domain\Store\Notifications\NewOrderNotification;
use App\eraCms\Website\Controllers\APIController;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class ResendOrderNotification extends APIController
{
    public function __invoke(Order $order)
    {
        $user = Auth::user();

        if ($order->isOwnedBy($user)) {
            $user->notify(new NewOrderNotification($order, false));

            $message = [
                'text' => __('store.notification.order_resent'),
                'type' => 'success',
            ];

            return $this->responseWithSuccess($message);
        }

        return $this->apiResponse();
    }
}
