<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Metric;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MetricJsonApiContractTest extends TestCase
{
    use RefreshDatabase;

    private Metric $metric;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        $this->metric = Metric::factory()->create([
            'is_active' => 1,
            'sort' => 2,
            'value' => 42,
            'unit' => '+',
        ]);
    }

    #[Test]
    public function show_returns_a_json_api_document(): void
    {
        $response = $this->getJson("/api/v1/metrics/{$this->metric->id}");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('data.type', 'metrics');
        $response->assertJsonPath('data.id', (string) $this->metric->id);
        $response->assertJsonPath('jsonapi.version', '1.1');
        $response->assertJsonPath('meta.locale', 'en');
    }

    #[Test]
    public function the_attributes_are_the_agreed_whitelist(): void
    {
        $response = $this->getJson("/api/v1/metrics/{$this->metric->id}");

        $this->assertSame([
            'title', 'value', 'unit',
            'is_active', 'sort',
            'created_at', 'updated_at',
        ], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function the_counter_keeps_its_numeric_type(): void
    {
        $response = $this->getJson("/api/v1/metrics/{$this->metric->id}");

        $this->assertSame(42, $response->json('data.attributes.value'));
        $response->assertJsonPath('data.attributes.unit', '+');
    }

    /**
     * The model declares a `slug` in `$sluggable`, but no column backs it on
     * either table: R04 rules it out as identity and R05 as an attribute.
     */
    #[Test]
    public function the_phantom_slug_is_not_part_of_the_contract(): void
    {
        $response = $this->getJson("/api/v1/metrics/{$this->metric->id}");

        $response->assertJsonMissingPath('data.attributes.slug');
    }

    #[Test]
    public function a_record_without_a_translation_is_hidden(): void
    {
        app()->setLocale('it');
        $italianOnly = Metric::factory()->create(['is_active' => 1]);
        app()->setLocale('en');

        $this->getJson("/api/v1/metrics/{$italianOnly->id}")->assertStatus(404);

        $index = $this->getJson('/api/v1/metrics');
        $this->assertSame(
            [$this->metric->id],
            array_map('intval', array_column($index->json('data'), 'id'))
        );
    }

    #[Test]
    public function sparse_fieldsets_narrow_the_attributes(): void
    {
        $response = $this->getJson("/api/v1/metrics/{$this->metric->id}?fields[metrics]=title,value");

        $this->assertSame(['title', 'value'], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function index_paginates_and_keeps_the_locale_meta(): void
    {
        Metric::factory()->count(2)->create(['is_active' => 1]);

        $response = $this->getJson('/api/v1/metrics');

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.type', 'metrics');
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.per_page', 10);
        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']]);
    }

    #[Test]
    public function the_collection_is_ordered_by_sort_then_id(): void
    {
        $first = Metric::factory()->create(['is_active' => 1, 'sort' => 1]);
        $sameSort = Metric::factory()->create(['is_active' => 1, 'sort' => 2]);

        $response = $this->getJson('/api/v1/metrics');

        $this->assertSame(
            [$first->id, $this->metric->id, $sameSort->id],
            array_map('intval', array_column($response->json('data'), 'id'))
        );
    }

    #[Test]
    public function index_hides_unpublished_metrics(): void
    {
        Metric::factory()->create(['is_active' => 0]);

        $response = $this->getJson('/api/v1/metrics');

        $this->assertSame(
            [$this->metric->id],
            array_map('intval', array_column($response->json('data'), 'id'))
        );
    }

    #[Test]
    public function show_returns_404_for_an_unpublished_metric(): void
    {
        $unpublished = Metric::factory()->create(['is_active' => 0]);

        $this->getJson("/api/v1/metrics/{$unpublished->id}")->assertStatus(404);
    }

    #[Test]
    public function a_non_numeric_identifier_is_not_a_server_error(): void
    {
        $this->getJson('/api/v1/metrics/abc')->assertStatus(404);
    }

    #[Test]
    public function the_endpoints_require_authentication(): void
    {
        $this->refreshApplication();

        $this->getJson('/api/v1/metrics')->assertStatus(401);
        $this->getJson('/api/v1/metrics/1')->assertStatus(401);
    }
}
