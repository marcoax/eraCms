<?php

namespace Tests\Feature\Api\User;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\UserHelper;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;
    use UserHelper;
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

    }

    #[Test]
    public function it_possible_get_current_user_data(): void
    {
        Sanctum::actingAs(
            User::factory()->create(),
        );

        $response = $this->getJson(route('developer.user.show'));
        $response->assertStatus(200);
        $response->assertJsonPath('data.email', auth_user()->email);
        $response->assertJsonPath('data.firstname', auth_user()->firstname);
        $response->assertJsonPath('data.lastname', auth_user()->lastname);
    }

    #[Test]
    public function it_not_possible_access_if_not_logged(): void
    {
        $response = $this->getJson(route('developer.user.show'));
        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }
}
