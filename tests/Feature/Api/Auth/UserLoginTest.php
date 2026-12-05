<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Testing\Fluent\AssertableJson;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class UserLoginTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;
    use WithoutMiddleware;

    #[Test]
    public function its_possible_login_user()
    {
        $data = $this->getUserRegistrationData();

        $response = $this->json('POST', 'api/v1/auth/register', $data);
        $response->assertStatus(200);

        $response = $this->json('POST', 'api/v1/auth/login', $data);
        $response->assertStatus(200);
        $responseBag = ['token', 'status', 'error', 'message', 'server_time', 'data'];
        $response->assertJson(fn (AssertableJson $json) => $json->hasAll($responseBag));

    }

    #[Test]
    public function its_not_possible_login_with_invalid_credentials()
    {
        $data = $this->getUserRegistrationData();

        $response = $this->json('POST', 'api/v1/auth/register', $data);
        $response->assertStatus(200);
        $data['password'] = '1';
        $response = $this->json('POST', 'api/v1/auth/login', $data);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $responseBag = ['status', 'error', 'message', 'server_time', 'data'];
        $response->assertJson(fn (AssertableJson $json) => $json->hasAll($responseBag));
        $response->assertJsonPath('status', 'KO');
    }

    #[Test]
    public function repeated_login_requests_do_not_reuse_tokens_or_validation_errors(): void
    {
        $data = $this->getUserRegistrationData();
        $this->postJson('api/v1/auth/register', $data)->assertOk();
        $this->postJson('api/v1/auth/login', $data)->assertOk()->assertJsonStructure(['token']);

        $this->postJson('api/v1/auth/login', [...$data, 'password' => 'WrongPassword!123'])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'KO')
            ->assertJsonPath('error.description', 'invalid_credentials')
            ->assertJsonMissingPath('token')
            ->assertJsonMissingPath('msg')
            ->assertJsonMissingPath('error_code');

        $this->postJson('api/v1/auth/login', $data)->assertOk()
            ->assertJsonPath('status', 'OK')
            ->assertJsonPath('error', '')
            ->assertJsonStructure(['token'])
            ->assertJsonMissingPath('msg')
            ->assertJsonMissingPath('error_code');
    }

    #[Test]
    public function a_deactivated_user_with_the_right_password_gets_the_invalid_credentials_error(): void
    {
        $user = User::factory()->create(['is_active' => 0]);

        $this->postJson('api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('error.description', 'invalid_credentials')
            ->assertJsonMissingPath('token');
    }

    #[Test]
    public function a_token_stops_working_once_its_user_is_deactivated(): void
    {
        $this->withMiddleware();
        $user = User::factory()->create(['is_active' => 1]);
        $token = $this->postJson('api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->json('token');

        $this->app['auth']->guard('web')->logout();
        $this->withToken($token)->getJson(route('developer.user.show'))->assertOk();

        $this->app['auth']->forgetGuards();
        $user->forceFill(['is_active' => 0])->save();
        $this->withToken($token)->getJson(route('developer.user.show'))->assertUnauthorized();
    }

    protected function getUserRegistrationData(): array
    {
        $password = 'PinoScotto@2001';

        $data['firstname'] = $this->faker->firstName;
        $data['lastname'] = $this->faker->lastName;
        $data['password'] = $password;
        $data['password_confirmation'] = $password;
        $data['email'] = $this->faker->email;

        return $data;
    }
}
