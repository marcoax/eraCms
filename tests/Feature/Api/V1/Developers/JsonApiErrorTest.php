<?php

namespace Tests\Feature\Api\V1\Developers;

use App\eraCms\Api\Support\JsonApiError;
use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class JsonApiErrorTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function unauthenticated_requests_get_an_english_json_api_error_by_default(): void
    {
        $response = $this->getJson('/api/v1/news');

        $response->assertStatus(401);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertHeader('Content-Language', 'en');
        $response->assertExactJson([
            'errors' => [
                ['status' => '401', 'title' => 'Unauthorized', 'detail' => 'Authentication required.'],
            ],
        ]);
    }

    #[Test]
    public function unauthenticated_requests_get_an_italian_json_api_error_when_requested(): void
    {
        $response = $this->getJson('/api/v1/news', ['Accept-Language' => 'it-IT']);

        $response->assertStatus(401);
        $response->assertHeader('Content-Language', 'it');
        $response->assertJsonPath('errors.0.detail', 'Autenticazione richiesta.');
    }

    #[Test]
    public function a_missing_news_gets_a_json_api_error_without_leaking_the_model_class(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/v1/news/99999');

        $response->assertStatus(404);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertExactJson([
            'errors' => [
                ['status' => '404', 'title' => 'Not Found', 'detail' => 'The requested resource does not exist.'],
            ],
        ]);
    }

    #[Test]
    public function an_unknown_route_under_the_resource_surface_negotiates_its_error_language(): void
    {
        $response = $this->getJson('/api/v1/does-not-exist', ['Accept-Language' => 'it-IT']);

        $response->assertStatus(404);
        $response->assertHeader('Content-Language', 'it');
        $response->assertJsonPath('errors.0.status', '404');
        $response->assertJsonPath('errors.0.detail', 'La risorsa richiesta non esiste.');
    }

    /**
     * The API fallback must not let unknown URLs reach the website's own
     * Route::fallback(), which redirects to the localised homepage.
     */
    #[Test]
    public function unknown_api_paths_outside_v1_also_fail_as_api(): void
    {
        $this->getJson('/api/store/does-not-exist')->assertStatus(404);
    }

    /**
     * The cart, catalogue, teams and the `services/` routes were removed from the
     * User API; tags moved to `tags/{relation?}`.
     */
    #[Test]
    #[TestWith(['/api/v1/cart'])]
    #[TestWith(['/api/v1/catalogue'])]
    #[TestWith(['/api/v1/services/hp-slider'])]
    #[TestWith(['/api/v1/services/country'])]
    #[TestWith(['/api/v1/services/country/IT'])]
    #[TestWith(['/api/v1/services/province'])]
    #[TestWith(['/api/v1/services/province/MI'])]
    #[TestWith(['/api/v1/services/tag'])]
    #[TestWith(['/api/v1/services/tag/news'])]
    #[TestWith(['/api/v1/teams'])]
    #[TestWith(['/api/v1/teams/1'])]
    public function removed_endpoints_answer_404_as_json_api(string $uri): void
    {
        $response = $this->getJson($uri);

        $response->assertNotFound();
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('errors.0.status', '404');
    }

    /**
     * Writes on an unknown path meet the GET-only Route::fallback() and answer 405: a write
     * catch-all would also answer 404 to a wrong method on a real route, losing its Allow header.
     */
    #[Test]
    #[TestWith(['POST', '/api/v1/cart/add-item'])]
    #[TestWith(['PUT', '/api/v1/cart/update-quantity-stepper/token'])]
    #[TestWith(['DELETE', '/api/v1/cart/token/1'])]
    public function removed_cart_writes_fail_as_json_api(string $method, string $uri): void
    {
        $response = $this->json($method, $uri);

        $response->assertStatus(405);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('errors.0.status', '405');
    }

    #[Test]
    public function a_successful_response_is_left_alone(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $news = News::factory()->create(['is_active' => 1, 'published_at' => now()->subDay()]);

        $response = $this->getJson("/api/v1/news/{$news->id}");

        $response->assertStatus(200);
        $response->assertJsonMissingPath('errors');
    }

    #[Test]
    public function rpc_routes_keep_the_legacy_error_shape(): void
    {
        $response = $this->getJson('/api/v1/user');

        $response->assertStatus(401);
        $response->assertExactJson(['message' => 'Not authenticated']);
    }

    #[Test]
    public function method_not_allowed_errors_preserve_the_allow_header(): void
    {
        $this->postJson('/api/v1/news')
            ->assertStatus(405)
            ->assertHeader('Allow', 'GET, HEAD');
    }

    #[Test]
    public function validation_errors_carry_a_pointer_per_field(): void
    {
        $converted = JsonApiError::from(
            response()->json(['message' => 'The given data was invalid.'], 422),
            ValidationException::withMessages([
                'title' => 'The title field is required.',
                'date' => 'The date field is required.',
            ])
        );

        $this->assertSame([
            'errors' => [
                [
                    'status' => '422',
                    'title' => 'Unprocessable Content',
                    'detail' => 'The title field is required.',
                    'source' => ['pointer' => '/data/attributes/title'],
                ],
                [
                    'status' => '422',
                    'title' => 'Unprocessable Content',
                    'detail' => 'The date field is required.',
                    'source' => ['pointer' => '/data/attributes/date'],
                ],
            ],
        ], $converted->getData(true));
    }

    #[Test]
    public function the_trace_is_exposed_in_meta_only_when_debugging(): void
    {
        config(['app.debug' => true]);

        $debugging = JsonApiError::from(response()->json([], 500), new RuntimeException('boom'));

        $this->assertArrayHasKey('meta', $debugging->getData(true)['errors'][0]);

        config(['app.debug' => false]);

        $production = JsonApiError::from(response()->json([], 500), new RuntimeException('boom'));

        $this->assertArrayNotHasKey('meta', $production->getData(true)['errors'][0]);
        $this->assertSame('Internal server error.', $production->getData(true)['errors'][0]['detail']);
    }
}
