<?php

namespace Tests\Feature;

use App\eraCms\Domain\User\Notifications\UserResetPasswordNotification;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserResetPasswordNotificationTest extends TestCase
{
    #[Test]
    public function the_subject_uses_the_website_name_instead_of_the_framework_name(): void
    {
        config([
            'app.name' => 'Framework Name',
            'eraCms.website.option.app.name' => 'Website Name',
        ]);

        $mail = (new UserResetPasswordNotification('reset-token'))->toMail(User::factory()->make());

        $this->assertStringContainsString('Website Name', $mail->subject);
        $this->assertStringNotContainsString('Framework Name', $mail->subject);
    }
}
