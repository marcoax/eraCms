<?php

namespace App\eraCms\Domain\Newsletter\Notifications;

use App\Models\Newsletter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

class NewsletterSubscribeUserNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Newsletter $data) {}

    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $subject = __('website.mail_message.subscribe_newsletter_subject').' - '.config('eraCms.website.option.app.name');

        return (new MailMessage)
            ->subject($subject)
            ->greeting(__('website.mail_message.greeting'))
            ->line(__('website.mail_message.subscribe_newsletter_feedback'))
            ->when($this->data->coupon_code, function (MailMessage $mail) {
                return $mail
                    ->line(
                        new HtmlString('<h2 style="text-align: center">'
                            .__('website.mail_message.subscribe_newsletter_coupon_message')
                            .'</h2>')
                    )
                    ->action($this->data->coupon_code, $this->data->coupon_url);
            })
            ->line('')
            ->salutation(trans('website.mail_message.firm'));
    }
}
