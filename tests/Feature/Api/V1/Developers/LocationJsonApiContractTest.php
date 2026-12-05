<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LocationJsonApiContractTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        $this->location = Location::factory()->create([
            'is_active' => 1,
            'sort' => 2,
            'lat' => 45.46427,
            'lng' => 9.18951,
        ]);
    }

    #[Test]
    public function show_returns_a_json_api_document(): void
    {
        $response = $this->getJson("/api/v1/locations/{$this->location->id}");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('data.type', 'locations');
        $response->assertJsonPath('data.id', (string) $this->location->id);
        $response->assertJsonPath('jsonapi.version', '1.1');
        $response->assertJsonPath('meta.locale', 'en');
    }

    #[Test]
    public function the_attributes_are_the_agreed_whitelist(): void
    {
        $response = $this->getJson("/api/v1/locations/{$this->location->id}");

        $this->assertSame([
            'title', 'subtitle', 'description', 'info', 'slug',
            'seo_title', 'seo_description',
            'full_address', 'street', 'number', 'zip_code', 'city', 'province',
            'country_code', 'phone', 'mobile', 'email', 'vat', 'link',
            'lat', 'lng', 'doc',
            'image', 'thumbnail', 'is_active', 'sort',
            'created_at', 'updated_at',
        ], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function the_identifier_and_the_parent_key_are_never_attributes(): void
    {
        $response = $this->getJson("/api/v1/locations/{$this->location->id}");

        $response->assertJsonMissingPath('data.attributes.id');
        $response->assertJsonMissingPath('data.attributes.type');
        $response->assertJsonMissingPath('data.attributes.parent_id');
    }

    /**
     * Coordinates come back from the driver as decimal strings. A client
     * plotting a marker needs numbers, and a missing point must stay null
     * rather than collapse to the 0,0 in the Gulf of Guinea.
     */
    #[Test]
    public function coordinates_are_numbers_and_survive_being_absent(): void
    {
        $response = $this->getJson("/api/v1/locations/{$this->location->id}");

        $this->assertSame(45.46427, $response->json('data.attributes.lat'));
        $this->assertSame(9.18951, $response->json('data.attributes.lng'));

        $unmapped = Location::factory()->create(['is_active' => 1, 'lat' => null, 'lng' => null]);

        $response = $this->getJson("/api/v1/locations/{$unmapped->id}");
        $response->assertJsonPath('data.attributes.lat', null);
        $response->assertJsonPath('data.attributes.lng', null);
    }

    /**
     * `getDocUrl()` returns a bare folder URL when there is no document, which
     * is not a document: the source column decides.
     */
    #[Test]
    public function a_location_without_an_attached_document_reports_null(): void
    {
        $response = $this->getJson("/api/v1/locations/{$this->location->id}");

        $response->assertJsonPath('data.attributes.doc', null);
        $response->assertJsonPath('data.attributes.image', null);
        $response->assertJsonPath('data.attributes.thumbnail', null);
    }

    #[Test]
    public function no_relationships_are_declared(): void
    {
        $response = $this->getJson("/api/v1/locations/{$this->location->id}?include=children");

        $response->assertStatus(200);
        $response->assertJsonMissingPath('data.relationships');
        $response->assertJsonMissingPath('included');
    }

    #[Test]
    public function a_record_without_a_translation_is_hidden(): void
    {
        app()->setLocale('it');
        $italianOnly = Location::factory()->create(['is_active' => 1]);
        app()->setLocale('en');

        $this->getJson("/api/v1/locations/{$italianOnly->id}")->assertStatus(404);

        $index = $this->getJson('/api/v1/locations');
        $this->assertSame(
            [$this->location->id],
            array_map('intval', array_column($index->json('data'), 'id'))
        );
    }

    #[Test]
    public function sparse_fieldsets_narrow_the_attributes(): void
    {
        $response = $this->getJson(
            "/api/v1/locations/{$this->location->id}?fields[locations]=title,lat,lng"
        );

        $this->assertSame(['title', 'lat', 'lng'], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function index_paginates_and_keeps_the_locale_meta(): void
    {
        Location::factory()->count(2)->create(['is_active' => 1]);

        $response = $this->getJson('/api/v1/locations');

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.type', 'locations');
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.per_page', 10);
        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']]);
    }

    #[Test]
    public function the_collection_is_ordered_by_sort_then_id(): void
    {
        $first = Location::factory()->create(['is_active' => 1, 'sort' => 1]);
        $sameSort = Location::factory()->create(['is_active' => 1, 'sort' => 2]);

        $response = $this->getJson('/api/v1/locations');

        $this->assertSame(
            [$first->id, $this->location->id, $sameSort->id],
            array_map('intval', array_column($response->json('data'), 'id'))
        );
    }

    #[Test]
    public function index_hides_unpublished_locations(): void
    {
        Location::factory()->create(['is_active' => 0]);

        $response = $this->getJson('/api/v1/locations');

        $this->assertSame(
            [$this->location->id],
            array_map('intval', array_column($response->json('data'), 'id'))
        );
    }

    #[Test]
    public function show_returns_404_for_an_unpublished_location(): void
    {
        $unpublished = Location::factory()->create(['is_active' => 0]);

        $this->getJson("/api/v1/locations/{$unpublished->id}")->assertStatus(404);
    }

    #[Test]
    public function a_non_numeric_identifier_is_not_a_server_error(): void
    {
        $this->getJson('/api/v1/locations/abc')->assertStatus(404);
    }

    #[Test]
    public function the_endpoints_require_authentication(): void
    {
        $this->refreshApplication();

        $this->getJson('/api/v1/locations')->assertStatus(401);
        $this->getJson('/api/v1/locations/1')->assertStatus(401);
    }
}
