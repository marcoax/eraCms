<?php

namespace Tests\Feature\Api\Auth;

use App\eraCms\Domain\User\Notifications\UserResetPasswordNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_active_user_gets_a_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson('api/v1/auth/forgot', ['email' => $user->email])
            ->assertOk()
            ->assertJsonPath('message', __('passwords.sent'));

        Notification::assertSentTo($user, UserResetPasswordNotification::class);
    }

    #[Test]
    public function a_deactivated_user_gets_no_reset_link_and_the_unknown_email_answer(): void
    {
        Notification::fake();
        $user = User::factory()->create(['is_active' => 0]);
        $unknownEmail = $this->postJson('api/v1/auth/forgot', ['email' => 'nobody@eracms.test']);

        $this->postJson('api/v1/auth/forgot', ['email' => $user->email])
            ->assertStatus($unknownEmail->status())
            ->assertJsonPath('status', $unknownEmail->json('status'))
            ->assertJsonPath('message', $unknownEmail->json('message'));

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }
}
