<?php

namespace Tests\Feature\Api\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Testing\Fluent\AssertableJson;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;
    use WithoutMiddleware;

    #[Test]
    public function when_register_user_token_is_provided_in_response()
    {
        $data = $this->getUserRegistrationData();
        $response = $this->json('POST', 'api/v1/auth/register', $data);
        $this->assertDatabaseHas('users', ['email' => $data['email']]);
        $response->assertSessionDoesntHaveErrors();
        $response->assertStatus(200);
        $response->assertJson(fn (AssertableJson $json) => $json->has('token')->has('message')->has('status')
        );
    }

    #[Test]
    public function it_not_possible_register_user_without_email()
    {
        $data = $this->getUserRegistrationData();
        $data['email'] = '';
        $response = $this->json('POST', 'api/v1/auth/register', $data);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);

        $response->assertJsonPath('error.validation.email.0', 'The email field is required.');

    }

    #[Test]
    public function it_not_possible_register_user_with_missing_parameter()
    {
        $data = $this->getUserRegistrationData();
        $data['lastname'] = '';
        $response = $this->json('POST', 'api/v1/auth/register', $data);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $response->assertJsonPath('error.description', 'invalid_parameters');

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
