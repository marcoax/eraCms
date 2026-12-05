<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Article;
use App\Models\Course;
use App\Models\Faq;
use App\Models\Links;
use App\Models\Location;
use App\Models\Metric;
use App\Models\News;
use App\Models\Product;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Every JSON:API collection serves the negotiated language in the document's
 * top-level meta, not just news.
 */
class LocaleMetaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function jsonApiResources(): array
    {
        return [
            'news' => ['news'],
            'faqs' => ['faqs'],
            'articles' => ['articles'],
            'projects' => ['projects'],
            'courses' => ['courses'],
            'links' => ['links'],
            'metrics' => ['metrics'],
            'locations' => ['locations'],
            'product' => ['product'],
        ];
    }

    private function publish(string $resource): Model
    {
        return match ($resource) {
            'news' => News::factory()->create(['is_active' => 1, 'published_at' => now()->subDay()]),
            'faqs' => Faq::factory()->create(['is_active' => 1]),
            'articles' => Article::factory()->create(['is_active' => 1]),
            'projects' => Project::factory()->create(['is_active' => 1]),
            'courses' => Course::factory()->create(['is_active' => 1]),
            'links' => Links::factory()->create(['is_active' => 1]),
            'metrics' => Metric::factory()->create(['is_active' => 1]),
            'locations' => Location::factory()->create(['is_active' => 1]),
            'product' => Product::factory()->create(['is_active' => 1]),
        };
    }

    #[Test]
    #[DataProvider('jsonApiResources')]
    public function show_serves_the_negotiated_locale_in_meta(string $resource): void
    {
        $model = $this->publish($resource);

        $response = $this->getJson(route("developer.{$resource}.show", $model->id));

        $response->assertStatus(200);
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.available_locales', ['en', 'it']);
    }

    #[Test]
    #[DataProvider('jsonApiResources')]
    public function index_serves_the_locale_meta_alongside_the_pagination_meta(string $resource): void
    {
        $this->publish($resource);

        $response = $this->getJson(route("developer.{$resource}.index"));

        $response->assertStatus(200);
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.available_locales', ['en', 'it']);
        // The locale meta must merge with Laravel's pagination meta, not replace it.
        $response->assertJsonPath('meta.total', 1);
        // The page size itself is not pinned here: it still differs per resource
        // (projects paginates 30, the others 10) until they share a constant.
        $response->assertJsonStructure(['meta' => ['per_page', 'current_page']]);
    }

    #[Test]
    #[DataProvider('jsonApiResources')]
    public function the_meta_locale_follows_content_negotiation(string $resource): void
    {
        // The factories translate into the active locale, and news is only
        // published where it has content in the negotiated one.
        app()->setLocale('it');
        $model = $this->publish($resource);
        app()->setLocale('en');

        $response = $this->getJson(
            route("developer.{$resource}.show", $model->id),
            ['Accept-Language' => 'it'],
        );

        $response->assertStatus(200);
        $response->assertJsonPath('meta.locale', 'it');
    }
}
