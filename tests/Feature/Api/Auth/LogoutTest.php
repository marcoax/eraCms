<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function logout_revokes_the_token_it_was_called_with(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('API TOKEN')->plainTextToken;
        $otherToken = $user->createToken('API TOKEN')->plainTextToken;

        $this->withToken($token)->getJson('api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', __('api.messages.user_logout_ok'));

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('api/v1/user')->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('api/v1/user')->assertOk();
    }

    #[Test]
    public function logout_from_the_first_party_spa_session_succeeds_without_a_token_to_revoke(): void
    {
        $user = User::factory()->create();
        $user->createToken('API TOKEN');

        $this->actingAs($user, 'web')
            ->withHeader('Referer', config('app.url'))
            ->getJson('api/v1/auth/logout')
            ->assertOk();

        $this->assertSame(1, $user->tokens()->count());
    }
}
