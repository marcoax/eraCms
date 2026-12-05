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
 * The publication flag is served as `is_active` by every JSON:API resource
 * (R36), always as a JSON boolean.
 */
class IsActiveAttributeTest extends TestCase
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
    public function show_serves_is_active_as_a_boolean(string $resource): void
    {
        $model = $this->publish($resource);

        $response = $this->getJson(route("developer.{$resource}.show", $model->id));

        $response->assertStatus(200);
        // assertSame, not assertTrue: `1` would satisfy a loose check.
        $this->assertSame(true, $response->json('data.attributes.is_active'));
    }

    #[Test]
    #[DataProvider('jsonApiResources')]
    public function index_serves_is_active_as_a_boolean(string $resource): void
    {
        $this->publish($resource);

        $response = $this->getJson(route("developer.{$resource}.index"));

        $response->assertStatus(200);
        $this->assertSame([true], array_column($response->json('data.*.attributes'), 'is_active'));
    }
}
