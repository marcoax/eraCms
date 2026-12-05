<?php

namespace Tests\Feature\Admin;

use App\eraCms\Domain\Admin\Notifications\AdminResetPasswordNotification;
use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function resetResponse(AdminUser $admin, string $password): TestResponse
    {
        return $this->post(route('admin_reset'), [
            'token' => Password::broker('admin')->createToken($admin),
            'email' => $admin->email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    #[Test]
    public function the_reset_form_escapes_the_email_from_the_link(): void
    {
        $resetUrl = url(admin_resolve_route('/password/reset/reset-token'));
        $email = '"><script>alert("xss")</script>@eracms.test';

        $this->get($resetUrl.'?'.http_build_query(['email' => $email]))
            ->assertSee('&lt;script&gt;alert(', false)
            ->assertSee('&lt;/script&gt;@eracms.test', false)
            ->assertDontSee($email, false);
    }

    #[Test]
    public function the_submitted_email_wins_after_a_validation_error(): void
    {
        $resetUrl = url(admin_resolve_route('/password/reset/reset-token')).'?email=original%40eracms.test';

        $this->from($resetUrl)->post(route('admin_reset'), [
            'token' => 'reset-token',
            'email' => 'corrected@eracms.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect($resetUrl)->assertSessionHasErrors('password');

        $this->get($resetUrl)
            ->assertSee('value="corrected@eracms.test"', false)
            ->assertDontSee('value="original@eracms.test"', false);
    }

    #[Test]
    public function the_reset_email_link_prefills_the_email_in_the_form(): void
    {
        $admin = AdminUser::factory()->create(['email' => 'reset+tag@eracms.test']);
        $resetUrl = null;
        Notification::fake();

        $this->post(route('admin_send_reset'), ['email' => $admin->email]);
        Notification::assertSentTo($admin, AdminResetPasswordNotification::class, function (AdminResetPasswordNotification $notification) use ($admin, &$resetUrl): bool {
            $resetUrl = $notification->toMail($admin)->actionUrl;

            return true;
        });

        $this->assertStringContainsString('?email=reset%2Btag%40eracms.test', $resetUrl);
        $this->get($resetUrl)
            ->assertSee('value="reset+tag@eracms.test"', false)
            ->assertSee('autocomplete="email"', false);
    }

    #[Test]
    public function an_administrator_can_reset_the_password_to_one_meeting_the_policy(): void
    {
        $admin = AdminUser::factory()->create();

        $this->resetResponse($admin, 'Str0ng!Pass')->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Str0ng!Pass', $admin->fresh()->password));
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    #[Test]
    public function a_deactivated_operator_gets_no_reset_link_and_the_unknown_email_error(): void
    {
        $admin = AdminUser::factory()->create(['is_active' => 0]);
        Notification::fake();

        $this->post(route('admin_send_reset'), ['email' => $admin->email])
            ->assertSessionHasErrors(['email' => trans('passwords.user')]);

        Notification::assertNothingSent();
    }

    #[Test]
    public function a_deactivated_operator_with_a_valid_token_is_not_logged_in(): void
    {
        $admin = AdminUser::factory()->create(['is_active' => 0]);
        $original = $admin->password;

        $this->resetResponse($admin, 'Str0ng!Pass')
            ->assertSessionHasErrors(['email' => trans('passwords.invalid')]);

        $this->assertGuest('admin');
        $this->assertSame($original, $admin->fresh()->password);
    }

    #[Test]
    public function a_password_breaking_the_policy_is_rejected(): void
    {
        $admin = AdminUser::factory()->create();
        $original = $admin->password;

        $this->resetResponse($admin, 'password')->assertSessionHasErrors('password');

        $this->assertSame($original, $admin->fresh()->password);
    }

    #[Test]
    public function a_nine_character_password_is_accepted_now_that_the_admin_minimum_is_eight(): void
    {
        $admin = AdminUser::factory()->create();

        $this->resetResponse($admin, 'Str0ng!Pa')->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Str0ng!Pa', $admin->fresh()->password));
    }
}
