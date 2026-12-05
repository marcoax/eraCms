<?php

namespace Tests\Feature\Api\User;

use App\eraCms\Domain\User\Action\RegisterUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\UserHelper;
use Tests\TestCase;

class UserPasswordUpdateTest extends TestCase
{
    use RefreshDatabase;
    use UserHelper;
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        $data = $this->getUserRegistrationData();
        $user = (new RegisterUser)->handle($data);
        $this->actingAs($user);
    }

    #[Test]
    public function an_user_can_update_is_password(): void
    {
        $user = auth()->user();

        $response = $this->post(route('developer.user.update_password'),
            ['current_password' => 'PinoScotto@2001', 'password' => 'PinoScotto@2002', 'password_confirmation' => 'PinoScotto@2002']);

        $response->assertStatus(200);
        $this->assertTrue(Hash::check('PinoScotto@2002', $user->fresh()->password));
    }

    #[Test]
    public function an_user_can_not_update_password_if_new_password_has_invalid_format(): void
    {
        $user = auth()->user();
        $originalPasswordHash = $user->password;

        $response = $this->post(route('developer.user.update_password'),
            ['current_password' => 'PinoScotto@2001', 'password' => 'otto2002', 'password_confirmation' => 'otto2002']);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);

        $response->assertJsonPath(
            'error.validation.password.0',
            'The password must contain at least one uppercase and one lowercase letter.'
        );
        $this->assertSame($originalPasswordHash, $user->fresh()->password);

    }

    #[Test]
    public function an_user_can_not_update_password_if_current_password_is_wrong(): void
    {
        $user = auth()->user();
        $originalPasswordHash = $user->password;

        $response = $this->post(route('developer.user.update_password'),
            ['current_password' => 'PinoScotto@2002', 'password' => 'PinoScotto@2002', 'password_confirmation' => 'PinoScotto@2002']);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $this->assertSame($originalPasswordHash, $user->fresh()->password);
    }
}
