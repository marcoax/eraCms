<?php

namespace App\eraCms\Domain\Contact\Notifications;

use App\Models\Contact;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Contact $contact) {}

    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $subject = trans('website.mail_message.contact').': '.$this->contact->name.' '.$this->contact->company;

        return (new MailMessage)
            ->subject($subject)
            ->replyTo($this->contact->email)
            ->view(['emails.contact.html', 'emails.contact.plain'], ['contact' => $this->contact]);
    }
}
