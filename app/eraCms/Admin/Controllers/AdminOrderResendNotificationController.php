<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Store\Order\Action\SendOrderNotificationAction;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * An operator resends an order's full Order Notification from the orders list. A failing send is
 * reported and answered as an error, leaving the order as it was.
 */
class AdminOrderResendNotificationController extends Controller
{
    use JsonApiResponse;

    public function __invoke(string $section, string $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        try {
            new SendOrderNotificationAction($order)->execute();
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseWithError(__('admin.order_notification.failed'));
        }

        return $this->setData(['notified_at' => $order->notified_at_display])
            ->responseWithSuccess(__('admin.order_notification.resent'));
    }
}
