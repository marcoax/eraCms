<?php

namespace Tests\Feature\Api\V1\Developers;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Api\User\V1\ProjectController;
use App\Models\Article;
use App\Models\Faq;
use App\Models\News;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The content collections share one page size, declared once on
 * `BaseApiController`, and each controller resolves it late so a subtype can
 * redeclare the constant.
 */
class PageSizeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clearPageSizeSettingCache();
        Sanctum::actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        $this->clearPageSizeSettingCache();

        parent::tearDown();
    }

    #[Test]
    public function content_collections_share_the_page_size_of_the_base_controller(): void
    {
        News::factory()->create(['is_active' => 1]);
        Article::factory()->create(['is_active' => 1]);
        Faq::factory()->create(['is_active' => 1]);
        Project::factory()->create(['is_active' => 1]);

        foreach (['news', 'articles', 'faqs', 'projects'] as $resource) {
            $response = $this->getJson("/api/v1/{$resource}");

            $response->assertStatus(200);
            $response->assertJsonPath('meta.per_page', BaseApiController::PER_PAGE);
        }
    }

    #[Test]
    #[DataProvider('sharedPageSizeEndpoints')]
    public function every_shared_page_size_collection_honors_the_client_page_size(string $endpoint): void
    {
        $response = $this->getJson("{$endpoint}?per_page=2");

        $response->assertStatus(200);
        $response->assertJsonPath('meta.per_page', 2);
        $this->assertStringContainsString('per_page=2', $response->json('links.first'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function sharedPageSizeEndpoints(): array
    {
        return [
            'articles' => ['/api/v1/articles'],
            'news' => ['/api/v1/news'],
            'faqs' => ['/api/v1/faqs'],
            'projects' => ['/api/v1/projects'],
            'courses' => ['/api/v1/courses'],
            'links' => ['/api/v1/links'],
            'metrics' => ['/api/v1/metrics'],
            'locations' => ['/api/v1/locations'],
            'product' => ['/api/v1/product'],
        ];
    }

    #[Test]
    public function the_legacy_catalogue_keeps_its_grid_page_size(): void
    {
        $this->refreshApplicationForWebsiteUri('/en/api/catalogue?per_page=2');
        $response = $this->getJson('/en/api/catalogue?per_page=2');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.per_page', 24);
    }

    #[Test]
    public function the_client_page_size_takes_precedence_over_the_api_setting(): void
    {
        Setting::query()->create([
            'key' => 'api:per_page',
            'value' => '3',
            'description' => 'Items per page',
            'domain' => 'api',
        ]);
        Project::factory()->count(3)->create(['is_active' => 1]);

        $response = $this->getJson('/api/v1/projects?per_page=2');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.per_page', 2);
        $response->assertJsonCount(2, 'data');
        $response->assertJsonPath('meta.total', 3);
    }

    #[Test]
    public function pagination_links_preserve_the_client_page_size(): void
    {
        Project::factory()->count(5)->create(['is_active' => 1]);

        $response = $this->getJson('/api/v1/projects?per_page=2&page=2');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.current_page', 2);
        $response->assertJsonPath('meta.per_page', 2);
        $response->assertJsonPath('meta.total', 5);
        $response->assertJsonPath('meta.locale', app()->getLocale());
        $response->assertJsonPath('meta.available_locales', array_keys(config('app.locales')));

        foreach (['first', 'last', 'prev', 'next'] as $link) {
            $this->assertStringContainsString('per_page=2', $response->json("links.{$link}"));
        }
    }

    #[Test]
    #[DataProvider('validBoundaryPageSizes')]
    public function the_client_accepts_page_sizes_at_both_boundaries(string $requestedPageSize): void
    {
        $response = $this->getJson('/api/v1/projects?'.http_build_query(['per_page' => $requestedPageSize]));

        $response->assertStatus(200);
        $response->assertJsonPath('meta.per_page', (int) $requestedPageSize);
    }

    #[Test]
    #[DataProvider('validBoundaryPageSizes')]
    public function the_setting_accepts_page_sizes_at_both_boundaries(string $configuredPageSize): void
    {
        Setting::query()->create([
            'key' => 'api:per_page',
            'value' => $configuredPageSize,
            'description' => 'Items per page',
            'domain' => 'api',
        ]);

        $response = $this->getJson('/api/v1/projects');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.per_page', (int) $configuredPageSize);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validBoundaryPageSizes(): array
    {
        return [
            'minimum' => ['1'],
            'maximum' => ['100'],
        ];
    }

    #[Test]
    public function the_api_setting_controls_the_page_size_when_the_client_omits_it(): void
    {
        Setting::query()->create([
            'key' => 'api:per_page',
            'value' => '2',
            'description' => 'Items per page',
            'domain' => 'api',
        ]);
        Project::factory()->count(3)->create(['is_active' => 1]);

        $response = $this->getJson('/api/v1/projects');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.per_page', 2);
        $response->assertJsonCount(2, 'data');
        $response->assertJsonPath('meta.total', 3);
    }

    #[Test]
    #[DataProvider('invalidClientPageSizes')]
    public function an_invalid_client_page_size_returns_a_json_api_validation_error(string $requestedPageSize): void
    {
        $response = $this->getJson('/api/v1/projects?'.http_build_query(['per_page' => $requestedPageSize]));

        $response->assertStatus(422);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('errors.0.status', '422');
        $response->assertJsonMissingPath('data');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidClientPageSizes(): array
    {
        return [
            'empty' => [''],
            'not numeric' => ['abc'],
            'zero' => ['0'],
            'negative' => ['-1'],
            'over the cap' => ['101'],
        ];
    }

    #[Test]
    #[DataProvider('invalidSettingPageSizes')]
    public function an_invalid_setting_page_size_falls_back_to_the_controller_default(string $configuredPageSize): void
    {
        Setting::query()->create([
            'key' => 'api:per_page',
            'value' => $configuredPageSize,
            'description' => 'Items per page',
            'domain' => 'api',
        ]);

        $response = $this->getJson('/api/v1/projects');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.per_page', 10);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSettingPageSizes(): array
    {
        return [
            'empty' => [''],
            'not numeric' => ['abc'],
            'zero' => ['0'],
            'negative' => ['-1'],
            'over the cap' => ['101'],
        ];
    }

    private function clearPageSizeSettingCache(): void
    {
        (new Setting)->clearCacheByKey(Setting::cachedKey('api:per_page') ?? '');
    }

    /**
     * The page size is resolved with `static::`, not `self::`: with `self::` the
     * constant would bind to the class that writes the `paginate()` call and the
     * override below would be silently ignored.
     */
    #[Test]
    public function a_subtype_paginates_with_its_own_page_size(): void
    {
        Project::factory()->count(3)->create(['is_active' => 1]);

        Route::middleware(['api', 'auth:sanctum'])
            ->get('/api/test/projects-with-own-page-size', [SmallPageProjectController::class, 'index']);

        $response = $this->getJson('/api/test/projects-with-own-page-size');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.per_page', SmallPageProjectController::PER_PAGE);
        $response->assertJsonCount(2, 'data');
        $response->assertJsonPath('meta.total', 3);
    }
}

class SmallPageProjectController extends ProjectController
{
    public const PER_PAGE = 2;
}
