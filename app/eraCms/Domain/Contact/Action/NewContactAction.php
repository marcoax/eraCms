<?php

namespace App\eraCms\Domain\Contact\Action;

use App\eraCms\Domain\Contact\Notifications\ContactRequestNotification;
use App\Models\Contact;
use Illuminate\Support\Facades\Notification;

class NewContactAction
{
    public function handle(array $data)
    {
        $contact = $this->createContact($data);
        Notification::route('mail', config('eraCms.website.option.app.email'))
            ->notify(new ContactRequestNotification($contact));
    }

    protected function createContact(array $data)
    {
        return Contact::create($data);
    }
}
