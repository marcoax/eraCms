<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiRateLimitTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function api_resource_routes_return_a_json_api_error_when_the_limit_is_exceeded(): void
    {
        Sanctum::actingAs(User::factory()->create());

        RateLimiter::for(
            'api',
            fn (Request $request): Limit => Limit::perMinute(1)
                ->by('api-rate-limit-test-'.$request->user()?->getAuthIdentifier())
        );

        $this->getJson('/api/v1/metrics')->assertOk();

        $response = $this->getJson('/api/v1/metrics');

        $response->assertTooManyRequests();
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertHeader('Content-Language', 'en');
        $response->assertHeader('Retry-After');
        $response->assertJsonPath('errors.0.status', '429');
        $response->assertJsonPath('errors.0.title', 'Too Many Requests');
        $response->assertJsonMissingPath('data');
    }
}
