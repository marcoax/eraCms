<?php

namespace Tests\Feature;

use App\eraCms\Domain\User\Notifications\UserResetPasswordNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_reset_form_escapes_the_email_from_the_link(): void
    {
        $this->refreshApplicationForWebsiteUri('/en/password/reset/reset-token');
        $resetUrl = '/en/password/reset/reset-token';
        $email = '"><script>alert("xss")</script>@eracms.test';

        $this->get($resetUrl.'?'.http_build_query(['email' => $email]))
            ->assertSee('&lt;script&gt;alert(', false)
            ->assertSee('&lt;/script&gt;@eracms.test', false)
            ->assertDontSee($email, false);
    }

    #[Test]
    public function the_submitted_email_wins_after_a_validation_error(): void
    {
        $this->refreshApplicationForWebsiteUri('/en/password/reset/reset-token');
        $resetUrl = '/en/password/reset/reset-token?email=original%40eracms.test';

        $this->get($resetUrl)->assertDontSee('role="alert"', false);

        $this->from($resetUrl)->post('/en/password/reset', [
            'token' => 'reset-token',
            'email' => 'corrected@eracms.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect($resetUrl)->assertSessionHasErrors('password');
        $passwordError = session('errors')->first('password');

        $this->get($resetUrl)
            ->assertSee('role="alert"', false)
            ->assertSeeText($passwordError)
            ->assertSee('value="corrected@eracms.test"', false)
            ->assertDontSee('value="original@eracms.test"', false);
    }

    #[Test]
    public function a_password_mismatch_marks_the_confirmation_field(): void
    {
        $resetUrl = '/en/password/reset/reset-token';
        $this->refreshApplicationForWebsiteUri($resetUrl);

        $this->from($resetUrl)->post('/en/password/reset', [
            'token' => 'reset-token',
            'email' => 'user@eracms.test',
            'password' => 'Str0ng!Pass',
            'password_confirmation' => 'Different!Pass1',
        ])->assertRedirect($resetUrl)
            ->assertSessionHasErrors('password_confirmation')
            ->assertSessionDoesntHaveErrors('password');

        $this->get($resetUrl)->assertSeeInOrder(['name="password_confirmation"', 'autofocus', '</base-password>'], false);
    }

    #[Test]
    public function the_reset_email_link_prefills_the_email_in_the_form(): void
    {
        $user = User::factory()->create(['email' => 'reset+tag@eracms.test']);
        $resetUrl = null;
        Notification::fake();

        $this->post('/password/email', ['email' => $user->email]);
        Notification::assertSentTo($user, UserResetPasswordNotification::class, function (UserResetPasswordNotification $notification) use ($user, &$resetUrl): bool {
            $resetUrl = $notification->toMail($user)->actionUrl;

            return true;
        });

        $this->assertStringContainsString('?email=reset%2Btag%40eracms.test', $resetUrl);
        $this->refreshApplicationForWebsiteUri(parse_url($resetUrl, PHP_URL_PATH));
        $this->get($resetUrl)
            ->assertSee('value="reset+tag@eracms.test"', false)
            ->assertSee('autocomplete="email"', false);
    }

    #[Test]
    public function requesting_a_reset_link_stores_a_token_and_notifies_the_user(): void
    {
        $formUrl = '/en/password/reset';
        $this->refreshApplicationForWebsiteUri($formUrl);
        Notification::fake();
        $user = User::factory()->create();

        $this->get($formUrl)->assertDontSee('role="status"', false);
        $this->from($formUrl)->post('/en/password/email', ['email' => $user->email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('passwords.sent'));
        $this->get($formUrl)->assertSee('role="status"', false)->assertSeeText(__('passwords.sent'));

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
        Notification::assertSentTo($user, UserResetPasswordNotification::class);
    }

    #[Test]
    public function a_user_resets_the_password_with_the_token_and_is_logged_in(): void
    {
        $user = User::factory()->create();
        $token = null;

        Notification::fake();
        $this->post('/password/email', ['email' => $user->email]);
        Notification::assertSentTo($user, UserResetPasswordNotification::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $response = $this->post('/password/reset', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'Str0ng!Pass',
            'password_confirmation' => 'Str0ng!Pass',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Str0ng!Pass', $user->fresh()->password));
        $this->assertTrue(Auth::check());
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    #[Test]
    public function an_unknown_email_is_rejected_with_a_validation_error(): void
    {
        Notification::fake();

        $this->post('/password/email', ['email' => 'nobody@eracms.test'])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    #[Test]
    public function a_deactivated_user_gets_no_reset_link_and_the_unknown_email_error(): void
    {
        $user = User::factory()->create(['is_active' => 0]);
        Notification::fake();

        $this->post('/password/email', ['email' => $user->email])
            ->assertSessionHasErrors(['email' => trans('passwords.user')]);

        Notification::assertNothingSent();
    }

    #[Test]
    public function a_deactivated_user_with_a_valid_token_is_not_logged_in(): void
    {
        $user = User::factory()->create(['is_active' => 0]);
        $original = $user->password;

        $this->post('/password/reset', [
            'token' => Password::broker()->createToken($user),
            'email' => $user->email,
            'password' => 'Str0ng!Pass',
            'password_confirmation' => 'Str0ng!Pass',
        ])->assertSessionHasErrors(['email' => trans('passwords.invalid')]);

        $this->assertGuest('web');
        $this->assertSame($original, $user->fresh()->password);
    }

    #[Test]
    public function an_invalid_token_does_not_change_the_password(): void
    {
        $user = User::factory()->create();
        $original = $user->password;

        $this->post('/password/reset', [
            'token' => 'not-a-real-token',
            'email' => $user->email,
            'password' => 'Str0ng!Pass',
            'password_confirmation' => 'Str0ng!Pass',
        ])->assertSessionHasErrors('email');

        $this->assertSame($original, $user->fresh()->password);
        $this->assertFalse(Auth::check());
    }
}
