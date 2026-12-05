<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ActiveAccountUserProviderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        Article::factory()->create(['slug' => 'profile']);
    }

    #[Test]
    public function a_remember_me_cookie_signs_an_active_operator_back_into_the_admin(): void
    {
        $admin = AdminUser::factory()->create(['remember_token' => 'admin-remember-token']);

        $this->withRememberCookie('admin', $admin)->get(route('admin_dashboard'))
            ->assertOk();

        $this->assertAuthenticatedAs($admin, 'admin');
    }

    #[Test]
    public function a_remember_me_cookie_does_not_sign_a_deactivated_operator_back_into_the_admin(): void
    {
        $admin = AdminUser::factory()->create(['remember_token' => 'admin-remember-token', 'is_active' => 0]);

        $this->withRememberCookie('admin', $admin)->get(route('admin_dashboard'))
            ->assertRedirect(admin_resolve_route('/login'));

        $this->assertGuest('admin');
    }

    #[Test]
    public function a_remember_me_cookie_signs_an_active_user_back_into_the_website(): void
    {
        $user = User::factory()->create(['remember_token' => 'user-remember-token']);

        $this->withRememberCookie('web', $user)->get('/users/profile')
            ->assertOk();

        $this->assertAuthenticatedAs($user, 'web');
    }

    #[Test]
    public function a_remember_me_cookie_does_not_sign_a_deactivated_user_back_into_the_website(): void
    {
        $user = User::factory()->create(['remember_token' => 'user-remember-token', 'is_active' => 0]);

        $this->withRememberCookie('web', $user)->get('/users/profile')
            ->assertRedirect(route('login'));

        $this->assertGuest('web');
    }

    /**
     * Sends the guard's recaller cookie with no session, as a browser does after the session expires.
     */
    private function withRememberCookie(string $guard, Authenticatable $account): static
    {
        return $this->withCookie(
            Auth::guard($guard)->getRecallerName(),
            $account->getAuthIdentifier().'|'.$account->getRememberToken().'|'.$account->getAuthPassword(),
        );
    }
}
