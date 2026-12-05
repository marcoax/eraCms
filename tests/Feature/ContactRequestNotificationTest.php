<?php

namespace Tests\Feature;

use App\eraCms\Domain\Contact\Notifications\ContactRequestNotification;
use App\Models\Contact;
use Illuminate\Notifications\AnonymousNotifiable;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContactRequestNotificationTest extends TestCase
{
    #[Test]
    public function the_visitor_message_is_escaped_and_keeps_its_line_breaks(): void
    {
        $contact = Contact::factory()->make(['message' => "Hello\n<script>alert('xss')</script>"]);

        $html = (new ContactRequestNotification($contact))->toMail(new AnonymousNotifiable)->render();

        $this->assertStringNotContainsString("<script>alert('xss')</script>", $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString("Hello<br />\n", $html);
    }
}
