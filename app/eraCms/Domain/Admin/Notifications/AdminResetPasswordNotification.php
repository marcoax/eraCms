<?php

namespace App\eraCms\Domain\Admin\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminResetPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $token) {}

    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(trans('passwords.mail_reset_subject').' - '.config('eraCms.website.option.app.name'))
            ->greeting(trans('website.mail_message.greeting'))
            ->line(trans('passwords.mail_reset_body'))
            ->action(trans('passwords.mail_reset_button'), url(admin_resolve_route('/password/reset/'.$this->token)).'?email='.rawurlencode($notifiable->getEmailForPasswordReset()))
            ->line(trans('passwords.mail_reset_footer'));
    }
}
