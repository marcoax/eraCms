<?php

namespace Tests\Feature\Api\User;

use App\eraCms\Domain\User\Action\RegisterUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\UserHelper;
use Tests\TestCase;

class UserUpdateTest extends TestCase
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
    public function an_user_can_update_is_data()
    {
        $payload['data'] = $this->getUserRegistrationData();
        $response = $this->postJson(route('developer.user.update'), $payload);
        $response->assertStatus(200);
    }

    #[Test]
    public function an_user_can_not_update_data_with_missing_parameter()
    {
        $payload['data'] = $this->getUserRegistrationData();
        $payload['data']['firstname'] = '';
        $response = $this->postJson(route('developer.user.update'), $payload['data']);

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);

    }

    #[Test]
    public function an_user_can_not_update_is_email_if_not_unique()
    {
        User::factory()->create(['email' => 'PINO@test.com', 'lastname' => 'test', 'firstname' => 'Name']);
        $payload['data'] = $this->getUserRegistrationData();
        $payload['data']['email'] = 'PINO@test.com';
        $response = $this->postJson(route('developer.user.update'), $payload['data']);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $response->assertJsonPath('error.description', 'email_already_used');

    }
}
