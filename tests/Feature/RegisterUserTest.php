<?php

namespace Tests\Feature;

use App\eraCms\Domain\User\Action\RegisterUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class RegisterUserTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    #[Test]
    public function it_possible_register_user()
    {
        $data = $this->getUserRegistrationData();
        $user = (new RegisterUser)->handle($data);
        $this->assertDatabaseHas('users', ['email' => $user->email]);
    }

    #[Test]
    public function it_possible_register_user_if_validated_data_is_provided()
    {
        $data = $this->getUserRegistrationData();
        $response = $this->json('POST', 'register', $data);
        $this->assertDatabaseHas('users', ['email' => $data['email']]);
        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect('/en');
    }

    #[Test]
    public function it_not_possible_register_user_without_email()
    {
        $data = $this->getUserRegistrationData();
        $data['email'] = '';
        $response = $this->json('POST', 'register', $data);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $response->assertJsonValidationErrors('email');

    }

    #[Test]
    public function it_not_possible_register_user_without_lastname()
    {
        $data = $this->getUserRegistrationData();
        $data['lastname'] = '';
        $response = $this->json('POST', 'register', $data);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $response->assertJsonValidationErrors('lastname');

    }

    #[Test]
    public function when_register_user_must_provide_an_unique_email()
    {

        $data = $this->getUserRegistrationData();

        (new RegisterUser)->handle($data);

        $response = $this->json('POST', 'register', $data);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $response->assertJsonValidationErrors('email');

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
