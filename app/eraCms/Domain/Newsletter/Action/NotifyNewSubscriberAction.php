<?php

namespace App\eraCms\Domain\Newsletter\Action;

use App\eraCms\Domain\Newsletter\Notifications\NewsletterSubscriberAdminNotification;
use App\eraCms\Domain\Newsletter\Notifications\NewsletterSubscribeUserNotification;
use App\Models\Newsletter;
use Illuminate\Support\Facades\Notification;

class NotifyNewSubscriberAction
{
    private Newsletter $newsletter;

    public function __construct(Newsletter $newsletter)
    {
        $this->newsletter = $newsletter;
    }

    /**
     * @return mixed
     */
    public function execute()
    {
        Notification::route('mail', config('eraCms.website.option.app.email'))
            ->notify(new NewsletterSubscriberAdminNotification($this->newsletter));

        Notification::route('mail', $this->newsletter->email)
            ->notify(new NewsletterSubscribeUserNotification($this->newsletter));
    }
}
