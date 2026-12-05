<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AuthRateLimitTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestWith(['api/v1/auth/login'])]
    #[TestWith(['api/v1/auth/register'])]
    #[TestWith(['api/v1/auth/forgot'])]
    public function it_answers_429_after_five_attempts_for_the_same_email_and_ip(string $uri): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson($uri, ['email' => 'mario@example.com', 'password' => 'wrong']);
        }

        $this->postJson($uri, ['email' => 'Mario@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests();
    }

    #[Test]
    public function the_limit_of_one_email_does_not_lock_out_another(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson('api/v1/auth/login', ['email' => 'mario@example.com', 'password' => 'wrong']);
        }

        $this->postJson('api/v1/auth/login', ['email' => 'luigi@example.com', 'password' => 'wrong'])
            ->assertStatus(422);
    }

    #[Test]
    public function an_internal_error_during_login_returns_a_generic_message(): void
    {
        User::factory()->create(['email' => 'mario@example.com', 'password' => 'Secret@2026pass']);
        Schema::drop('personal_access_tokens');

        $this->postJson('api/v1/auth/login', ['email' => 'mario@example.com', 'password' => 'Secret@2026pass'])
            ->assertServerError()
            ->assertJsonPath('message', __('api.errors.internal_server'))
            ->assertDontSee('personal_access_tokens');
    }
}
