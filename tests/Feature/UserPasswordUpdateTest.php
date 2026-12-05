<?php

namespace Tests\Feature;

use App\eraCms\Domain\User\Action\RegisterUser;
use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class UserPasswordUpdateTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        $data = $this->getUserRegistrationData();
        $user = (new RegisterUser)->handle($data);
        Article::factory()->create(['slug' => 'profile']);
        $this->actingAs($user);
    }

    #[Test]
    public function an_user_can_update_is_password(): void
    {
        $user = auth()->user();

        $response = $this->post(route('user.change-password'),
            ['current_password' => 'PinoScotto@2001', 'password' => 'PinoScotto@2002', 'password_confirmation' => 'PinoScotto@2002']);

        $response->assertRedirect(url_locale('/users/profile'));
        $response->assertSessionHas('success', trans('users.profile.update_password_success'));
        $this->assertTrue(Hash::check('PinoScotto@2002', $user->fresh()->password));
    }

    #[Test]
    public function an_user_can_not_update_password_if_new_password_has_invalid_format(): void
    {
        $user = auth()->user();
        $originalPasswordHash = $user->password;

        $response = $this->post(route('user.change-password'),
            ['current_password' => 'PinoScotto@2001', 'password' => 'otto2002', 'password_confirmation' => 'otto2002']);

        $response->assertStatus(Response::HTTP_FOUND);
        $response->assertInvalid('password');
        $this->assertSame($originalPasswordHash, $user->fresh()->password);
    }

    #[Test]
    public function an_user_can_not_update_password_if_current_password_is_wrong(): void
    {
        $user = auth()->user();
        $originalPasswordHash = $user->password;

        $response = $this->post(route('user.change-password'),
            ['current_password' => 'PinoScotto@2002', 'password' => 'PinoScotto@2002', 'password_confirmation' => 'PinoScotto@2002']);

        $response->assertStatus(Response::HTTP_FOUND);
        $response->assertInvalid('current_password');
        $this->assertSame($originalPasswordHash, $user->fresh()->password);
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
