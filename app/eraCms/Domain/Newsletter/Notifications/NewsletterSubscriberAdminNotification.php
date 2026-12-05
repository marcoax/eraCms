<?php

namespace App\eraCms\Domain\Newsletter\Notifications;

use App\Models\Newsletter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewsletterSubscriberAdminNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Newsletter $data) {}

    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(trans('website.mail_message.subscribe_newsletter_subject').' - '.config('eraCms.website.option.app.name'))
            ->greeting(trans('website.mail_message.greeting_admin'))
            ->line(trans('website.mail_message.subscribe_newsletter_text'))
            ->line($this->data->email)
            ->line('')
            ->salutation('');
    }
}
