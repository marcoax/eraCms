<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ReservedAreaGateTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestWith(['api/v1/auth/register'])]
    #[TestWith(['api/v1/auth/login'])]
    public function registration_and_login_answer_404_in_json_when_the_reserved_area_is_off(string $uri): void
    {
        config(['eraCms.capabilities.reserved-area' => false]);
        $user = User::factory()->create();

        $response = $this->postJson($uri, ['email' => $user->email, 'password' => 'password']);

        $response->assertNotFound();
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonMissingPath('token');
    }

    #[Test]
    public function the_password_reset_request_answers_404_and_sends_no_mail_when_the_reserved_area_is_off(): void
    {
        Notification::fake();
        config(['eraCms.capabilities.reserved-area' => false]);
        $user = User::factory()->create();

        $response = $this->postJson('api/v1/auth/forgot', ['email' => $user->email]);

        $response->assertNotFound();
        $response->assertHeader('Content-Type', 'application/json');
        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    #[Test]
    #[TestWith(['GET', 'api/v1/user'])]
    #[TestWith(['POST', 'api/v1/user/update'])]
    #[TestWith(['POST', 'api/v1/user/update-password'])]
    public function the_user_routes_answer_404_in_json_with_a_valid_token_when_the_reserved_area_is_off(string $method, string $uri): void
    {
        config(['eraCms.capabilities.reserved-area' => false]);
        $token = User::factory()->create()->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->json($method, $uri);

        $response->assertNotFound();
        $response->assertHeader('Content-Type', 'application/json');
    }

    #[Test]
    #[TestWith(['POST', 'api/v1/auth/register'])]
    #[TestWith(['POST', 'api/v1/auth/login'])]
    #[TestWith(['POST', 'api/v1/auth/forgot'])]
    #[TestWith(['GET', 'api/v1/user'])]
    #[TestWith(['POST', 'api/v1/user/update'])]
    #[TestWith(['POST', 'api/v1/user/update-password'])]
    public function the_gated_routes_answer_404_in_json_without_an_accept_header_when_the_reserved_area_is_off(string $method, string $uri): void
    {
        config(['app.debug' => false, 'eraCms.capabilities.reserved-area' => false]);
        $token = User::factory()->create()->createToken('test')->plainTextToken;

        $response = $this->call($method, $uri, server: [
            'HTTP_AUTHORIZATION' => "Bearer {$token}",
            'HTTP_ACCEPT' => null,
        ]);

        $response->assertNotFound();
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertExactJson(['message' => '']);
    }

    #[Test]
    public function logout_still_works_when_the_reserved_area_is_off(): void
    {
        config(['eraCms.capabilities.reserved-area' => false]);
        $token = User::factory()->create()->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', __('api.messages.user_logout_ok'));
    }

    #[Test]
    #[TestWith(['api/v1/news'])]
    public function routes_outside_the_reserved_area_still_answer_when_it_is_off(string $uri): void
    {
        config(['eraCms.capabilities.reserved-area' => false]);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson($uri)->assertOk();
    }

    #[Test]
    public function login_and_the_profile_work_when_the_reserved_area_is_on(): void
    {
        config(['eraCms.capabilities.reserved-area' => true]);
        $user = User::factory()->create();

        $token = $this->postJson('api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->json('token');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('api/v1/user')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }
}
