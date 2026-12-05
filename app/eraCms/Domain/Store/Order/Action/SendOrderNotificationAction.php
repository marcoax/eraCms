<?php

namespace App\eraCms\Domain\Store\Order\Action;

use App\eraCms\Domain\Store\Notifications\NewOrderNotification;
use App\Models\Order;

/**
 * Sends the full Order Notification — the customer's mail with the shop's copy — and records
 * when it went out. A failing send throws and leaves the previous notified_at unchanged.
 */
readonly class SendOrderNotificationAction
{
    public function __construct(private Order $order) {}

    /**
     * @throws \Throwable
     */
    public function execute(): void
    {
        $this->order->user->notify(new NewOrderNotification($this->order));

        $this->order->notified_at = now();
        $this->order->save();
    }
}
