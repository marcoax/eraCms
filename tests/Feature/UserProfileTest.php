<?php

namespace Tests\Feature;

use App\eraCms\Domain\User\Action\RegisterUser;
use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $data = $this->getUserRegistrationData();
        $this->user = (new RegisterUser)->handle($data);
        Article::factory()->create(['slug' => 'profile']);
        $this->actingAs($this->user);
    }

    #[Test]
    public function an_user_can_update_is_profile_data()
    {

        $response = $this->post('/users/profile',
            ['email' => $this->user->email, 'lastname' => 'test', 'firstname' => 'Name']);

        $response->assertRedirect(url_locale('/users/profile'));
        $response->assertSessionHas('success', trans('users.profile.update_profile_success'));
        $this->assertDatabaseHas('users', ['firstname' => 'Name']);

    }

    #[Test]
    public function an_user_can_update_is_email_if_unique()
    {

        $response = $this->post('/users/profile',
            ['email' => 'PINO@test.com', 'lastname' => 'test', 'firstname' => 'Name']);

        $response->assertRedirect(url_locale('/users/profile'));
        $this->assertDatabaseHas('users', ['email' => 'PINO@test.com']);
    }

    #[Test]
    public function an_user_can_not_update_is_email_if_not_unique()
    {
        User::factory()->create(['email' => 'PINO@test.com', 'lastname' => 'test', 'firstname' => 'Name']);

        $response = $this->post('/users/profile',
            ['email' => 'PINO@test.com', 'lastname' => 'test', 'firstname' => 'Name']);

        $response->assertStatus(Response::HTTP_FOUND);
        $response->assertInvalid('email');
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
