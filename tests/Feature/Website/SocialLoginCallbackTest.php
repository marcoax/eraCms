<?php

namespace Tests\Feature\Website;

use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\User;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

/**
 * The provider callback signs the visitor in only when its OAuth state matches the one
 * the redirect saved in this session. The provider is answered by a Guzzle mock.
 */
class SocialLoginCallbackTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    private MockHandler $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        config(['eraCms.capabilities.reserved-area' => true]);
        $this->flushSettingsCache();
        $this->createSetting('enable_social_auth', '1');

        $this->provider = new MockHandler;
        $this->queueProviderResponses(['access_token' => 'provider-token', 'refresh_token' => 'refresh-token', 'expires_in' => 3600]);
        config([
            'services.google.client_id' => 'google-test-id',
            'services.google.client_secret' => 'google-test-secret',
            'services.google.redirect' => 'https://eracms.test/social_auth/google/callback',
            'services.google.guzzle' => ['handler' => HandlerStack::create($this->provider)],
        ]);
    }

    #[Test]
    public function the_callback_signs_in_the_visitor_whose_state_matches_the_session(): void
    {
        $user = User::factory()->create(['email' => 'changed@example.com']);
        SocialAccount::factory()->create(['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'google-1']);

        $response = $this->withSession(['state' => 'expected-state'])
            ->get('/social_auth/google/callback?state=expected-state&code=provider-code');

        $response->assertRedirect(url_locale('users/dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('social_accounts', 1);
    }

    #[Test]
    public function a_first_callback_creates_and_signs_in_a_user_without_a_known_password(): void
    {
        $this->freezeSecond();
        $this->withSession(['state' => 'expected-state'])
            ->get('/social_auth/google/callback?state=expected-state&code=provider-code')
            ->assertRedirect(url_locale('users/dashboard'));

        $user = User::where('email', 'social@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-1',
            'token' => 'provider-token',
            'refresh_token' => 'refresh-token',
            'expires_at' => now()->addHour()->toDateTimeString(),
        ]);

        Auth::logout();
        $this->assertFalse(Auth::attempt(['email' => $user->email, 'password' => '']));
        $this->assertFalse(Auth::attempt(['email' => $user->email, 'password' => 'password']));
        $this->assertGuest();
    }

    #[Test]
    public function the_first_link_by_email_accepts_a_token_without_refresh_or_expiry(): void
    {
        $user = User::factory()->create(['email' => 'social@example.com']);
        $this->provider->reset();
        $this->queueProviderResponses(['access_token' => 'short-token']);

        $this->withSession(['state' => 'expected-state'])
            ->get('/social_auth/google/callback?state=expected-state&code=provider-code')
            ->assertRedirect(url_locale('users/dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-1',
            'token' => 'short-token',
            'refresh_token' => null,
            'expires_at' => null,
        ]);
    }

    #[Test]
    public function an_inactive_user_stays_signed_out_after_a_valid_provider_callback(): void
    {
        $user = User::factory()->create(['email' => 'social@example.com', 'is_active' => 0]);
        SocialAccount::factory()->create(['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'google-1']);

        $response = $this->withSession(['state' => 'expected-state'])
            ->get('/social_auth/google/callback?state=expected-state&code=provider-code');

        $this->assertGuest();
        $response->assertRedirect(url_locale('users/login'));
        $response->assertSessionHasErrors(['email' => __('auth.unauthorized')]);
    }

    #[Test]
    public function the_callback_refuses_a_state_that_differs_from_the_session(): void
    {
        $response = $this->withSession(['state' => 'expected-state'])
            ->get('/social_auth/google/callback?state=forged-state&code=provider-code');

        $this->assertRefused($response);
    }

    #[Test]
    public function the_callback_refuses_a_visitor_whose_session_holds_no_state(): void
    {
        $response = $this->get('/social_auth/google/callback?state=forged-state&code=provider-code');

        $this->assertRefused($response);
    }

    #[Test]
    #[TestWith([null])]
    #[TestWith(['0'])]
    public function the_callback_is_refused_when_the_setting_is_off(?string $setting): void
    {
        $this->setSettingOff($setting);

        $this->withSession(['state' => 'expected-state'])
            ->get('/social_auth/google/callback?state=expected-state&code=provider-code');

        $this->assertGuest();
        $this->assertSame(2, $this->provider->count());
    }

    /**
     * @param  array{access_token: string, refresh_token?: string, expires_in?: int}  $tokenResponse
     */
    private function queueProviderResponses(array $tokenResponse): void
    {
        $this->provider->append(
            new Response(200, ['Content-Type' => 'application/json'], json_encode($tokenResponse, JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode(['sub' => 'google-1', 'email' => 'social@example.com', 'name' => 'Social User'], JSON_THROW_ON_ERROR)),
        );
    }

    private function assertRefused(TestResponse $response): void
    {
        $response->assertRedirect(url_locale('users/login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(2, $this->provider->count(), 'The provider was contacted.');
        $this->assertDatabaseMissing('users', ['email' => 'social@example.com']);
    }

    /**
     * Null removes the row, as on an install that never seeded it.
     */
    private function setSettingOff(?string $value): void
    {
        Setting::query()->where('key', 'enable_social_auth')->delete();
        $this->flushSettingsCache();

        if ($value !== null) {
            $this->createSetting('enable_social_auth', $value);
        }
    }
}
