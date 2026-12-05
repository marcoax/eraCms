<?php

namespace App\eraCms\Domain\Store\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order, public bool $notifyToAdmin = true) {}

    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->order->newOrderEmailSubject())
            ->when(
                $this->notifyToAdmin,
                function (MailMessage $mail) {
                    return $mail->cc(config('eraCms.website.option.app.email_order'));
                }
            )->view(['eracms_store::emails.order-confirm-html', 'eracms_store::emails.order-confirm-plain'], ['order' => $this->order]);
    }
}
