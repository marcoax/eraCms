<?php

namespace Tests\Feature\Website;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

/**
 * The social login starts from the provider links of the login page: the Setting
 * enable_social_auth shows them and opens the routes, the .env credentials reach Socialite.
 *
 * The locale redirects are off as in the rest of the suite: the routes take their locale
 * prefix once, when the test kernel boots, so the redirect filter would bounce between / and /en.
 */
class SocialLoginRedirectTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    private const array CREDENTIALS = [
        'FACEBOOK_CLIENT_ID' => 'facebook-test-id',
        'FACEBOOK_CLIENT_SECRET' => 'facebook-test-secret',
        'FACEBOOK_CALLBACK_URL' => 'https://eracms.test/social_auth/facebook/callback',
        'GOOGLE_CLIENT_ID' => 'google-test-id',
        'GOOGLE_CLIENT_SECRET' => 'google-test-secret',
        'GOOGLE_CALLBACK_URL' => 'https://eracms.test/social_auth/google/callback',
    ];

    /** @var array<string, mixed> */
    private array $originalCredentials;

    protected function setUp(): void
    {
        $this->originalCredentials = array_intersect_key($_SERVER, self::CREDENTIALS);
        parent::setUp();

        foreach (self::CREDENTIALS as $key => $value) {
            $_SERVER[$key] = $value;
        }
        // Rebuilt after the boot: dotenv may overwrite keys it loaded itself in an earlier test.
        config(['services' => require config_path('services.php')]);

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        config(['eraCms.capabilities.reserved-area' => true]);
        $this->flushSettingsCache();
    }

    protected function tearDown(): void
    {
        try {
            parent::tearDown();
        } finally {
            foreach (array_keys(self::CREDENTIALS) as $key) {
                if (array_key_exists($key, $this->originalCredentials)) {
                    $_SERVER[$key] = $this->originalCredentials[$key];
                } else {
                    unset($_SERVER[$key]);
                }
            }
        }
    }

    #[Test]
    #[TestWith(['facebook', 'https://www.facebook.com/', 'facebook-test-id'])]
    #[TestWith(['google', 'https://accounts.google.com/', 'google-test-id'])]
    public function the_provider_link_of_the_login_page_leads_to_the_provider_with_the_credentials_from_the_environment(string $provider, string $providerUrl, string $clientId): void
    {
        $this->createSetting('enable_social_auth', '1');
        Article::factory()->create(['slug' => 'login']);

        $loginPage = $this->get('/users/login');
        $loginPage->assertOk();
        $this->assertSame(1, preg_match('#href="([^"]*/social_auth/'.$provider.')"#', $loginPage->getContent(), $link));

        $location = (string) $this->get($link[1])->headers->get('Location');

        $this->assertStringStartsWith($providerUrl, $location);
        $this->assertStringContainsString('client_id='.$clientId, $location);
        $this->assertStringContainsString('redirect_uri='.urlencode(self::CREDENTIALS[strtoupper($provider).'_CALLBACK_URL']), $location);
        $this->assertStringContainsString('state=', $location);
    }

    #[Test]
    #[TestWith([null])]
    #[TestWith(['0'])]
    public function the_social_login_is_refused_and_its_links_hidden_when_the_setting_is_off(?string $setting): void
    {
        if ($setting !== null) {
            $this->createSetting('enable_social_auth', $setting);
        }
        Article::factory()->create(['slug' => 'login']);

        $this->get('/users/login')->assertOk()->assertDontSee('/social_auth/', false);
        $this->get('/social_auth/google')->assertRedirect('/');
    }

    #[Test]
    #[TestWith(['https://evil.example/phish'])]
    #[TestWith(['//evil.example/phish'])]
    #[TestWith(['users/profile'])]
    public function a_destination_outside_the_allowed_list_is_not_kept_for_after_the_login(string $redirectTo): void
    {
        $this->createSetting('enable_social_auth', '1');

        $this->get('/social_auth/google?redirectTo='.urlencode($redirectTo))->assertRedirect();

        $this->assertFalse(session()->has('redirectToAfterSocialLogin'));
    }

    #[Test]
    public function an_allowed_destination_is_kept_for_after_the_login(): void
    {
        $this->createSetting('enable_social_auth', '1');

        $this->get('/social_auth/google?redirectTo=cart/address')->assertRedirect();

        $this->assertSame('cart/address', session('redirectToAfterSocialLogin'));
    }
}
