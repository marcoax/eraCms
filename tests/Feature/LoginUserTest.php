<?php

namespace Tests\Feature;

use App\eraCms\Domain\User\Action\RegisterUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LoginUserTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $data = $this->getUserRegistrationData();
        $this->user = (new RegisterUser)->handle($data);
    }

    #[Test]
    public function an_user_can_login_with_the_correct_credentials()
    {
        $response = $this->post('/users/login', ['email' => $this->user->email, 'password' => 'PinoScotto@2001']);
        $this->assertDatabaseHas('users', ['email' => $this->user->email]);
        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect(app()->getLocale().'/users/dashboard');
    }

    #[Test]
    public function an_user_cant_login_with_incorrect_password()
    {
        $response = $this->withExceptionHandling()->post('/users/login', []);
        $this->assertDatabaseHas('users', ['email' => $this->user->email]);
        $response->assertSessionHasErrors('password');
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
