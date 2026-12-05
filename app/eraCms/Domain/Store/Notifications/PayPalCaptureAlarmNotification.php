<?php

namespace App\eraCms\Domain\Store\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PayPalCaptureAlarmNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $capture  the webhook's capture resource
     */
    public function __construct(public string $eventType, public array $capture, public ?Order $order) {}

    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $reason = $this->eventType === 'PAYMENT.CAPTURE.DENIED' ? 'denied' : 'orphan';

        return new MailMessage()
            ->subject(config('app.name').' - '.__("store.paypal_alarm.{$reason}.subject"))
            ->line(__("store.paypal_alarm.{$reason}.line"))
            ->line(__('store.paypal_alarm.capture').': '.data_get($this->capture, 'id'))
            ->line(__('store.paypal_alarm.paypal_order').': '.data_get($this->capture, 'supplementary_data.related_ids.order_id'))
            ->line(__('store.paypal_alarm.amount').': '.data_get($this->capture, 'amount.value').' '.data_get($this->capture, 'amount.currency_code'))
            ->line(__('store.paypal_alarm.cart').': '.data_get($this->capture, 'custom_id'))
            ->when($this->order !== null, fn (MailMessage $mail): MailMessage => $mail->action(
                __('store.order.order').' N. '.$this->order->reference,
                ma_get_admin_edit_url($this->order),
            ));
    }
}
