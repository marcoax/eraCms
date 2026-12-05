<?php

namespace Tests\Feature;

use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\Cart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LogoutUserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
    }

    #[Test]
    public function logout_invalidates_the_session_and_regenerates_the_csrf_token(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['_token' => 'token-before-logout', 'cart' => 123])
            ->post('/logout');

        $response->assertRedirect();
        $this->assertGuest();
        $response->assertSessionMissing('cart');
        $this->assertNotSame('token-before-logout', session()->token());
    }

    #[Test]
    public function the_next_visitor_does_not_inherit_the_cart_of_the_user_who_logged_out(): void
    {
        $cart = Cart::factory()->create();

        $this->actingAs($cart->user)
            ->withSession(['cart' => $cart->id])
            ->post('/logout');

        $this->assertFalse(StoreHelper::getSessionCart());
    }

    #[Test]
    public function the_user_gets_their_cart_back_on_the_next_login(): void
    {
        config(['eraCms.capabilities.store' => true]);
        $cart = Cart::factory()->create();

        $this->actingAs($cart->user)
            ->withSession(['cart' => $cart->id])
            ->post('/logout');

        $this->post('/users/login', ['email' => $cart->user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($cart->user);
        $this->assertSame($cart->id, session('cart'));
    }

    #[Test]
    public function a_get_request_does_not_log_the_user_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/logout');

        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function an_inactive_user_still_gets_the_unauthorized_error_on_login(): void
    {
        $user = User::factory()->create(['is_active' => 0]);

        $response = $this->post('/users/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email' => trans('auth.unauthorized')]);
    }
}
