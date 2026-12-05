<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Links;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LinksJsonApiContractTest extends TestCase
{
    use RefreshDatabase;

    private Links $link;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        $this->link = Links::factory()->create(['is_active' => 1, 'sort' => 2]);
    }

    /**
     * The model is already plural, so the derived type stays `links` (R01).
     */
    #[Test]
    public function show_returns_a_json_api_document(): void
    {
        $response = $this->getJson("/api/v1/links/{$this->link->id}");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('data.type', 'links');
        $response->assertJsonPath('data.id', (string) $this->link->id);
        $response->assertJsonPath('jsonapi.version', '1.1');
        $response->assertJsonPath('meta.locale', 'en');
    }

    #[Test]
    public function the_attributes_are_the_agreed_whitelist(): void
    {
        $response = $this->getJson("/api/v1/links/{$this->link->id}");

        $this->assertSame([
            'title', 'subtitle', 'link',
            'image', 'thumbnail', 'is_active', 'sort',
            'created_at', 'updated_at',
        ], array_keys($response->json('data.attributes')));
    }

    /**
     * R08: the translated value in the negotiated language only, never the
     * `translations` relation and never a per-language object.
     */
    #[Test]
    public function the_translated_title_follows_content_negotiation(): void
    {
        app()->setLocale('it');
        $italian = Links::factory()->create(['is_active' => 1]);
        app()->setLocale('en');

        $response = $this->getJson(
            "/api/v1/links/{$italian->id}",
            ['Accept-Language' => 'it'],
        );

        $response->assertStatus(200);
        $response->assertJsonPath('meta.locale', 'it');
        $response->assertJsonPath(
            'data.attributes.title',
            $italian->translate('it')->title,
        );
        $response->assertJsonMissingPath('data.attributes.translations');
    }

    /**
     * R22: with `use_fallback = false`, a record with no content in the
     * negotiated language is not a husk with empty strings — it is absent.
     */
    #[Test]
    public function a_record_without_a_translation_is_hidden(): void
    {
        app()->setLocale('it');
        $italianOnly = Links::factory()->create(['is_active' => 1]);
        app()->setLocale('en');

        $this->getJson("/api/v1/links/{$italianOnly->id}")->assertStatus(404);

        $index = $this->getJson('/api/v1/links');
        $this->assertSame(
            [$this->link->id],
            array_map('intval', array_column($index->json('data'), 'id'))
        );
    }

    #[Test]
    public function sparse_fieldsets_narrow_the_attributes(): void
    {
        $response = $this->getJson("/api/v1/links/{$this->link->id}?fields[links]=title,link");

        $this->assertSame(['title', 'link'], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function index_paginates_and_keeps_the_locale_meta(): void
    {
        Links::factory()->count(2)->create(['is_active' => 1]);

        $response = $this->getJson('/api/v1/links');

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.type', 'links');
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.per_page', 10);
        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']]);
    }

    #[Test]
    public function the_collection_is_ordered_by_sort_then_id(): void
    {
        $first = Links::factory()->create(['is_active' => 1, 'sort' => 1]);
        $sameSort = Links::factory()->create(['is_active' => 1, 'sort' => 2]);

        $response = $this->getJson('/api/v1/links');

        $this->assertSame(
            [$first->id, $this->link->id, $sameSort->id],
            array_map('intval', array_column($response->json('data'), 'id'))
        );
    }

    #[Test]
    public function index_hides_unpublished_links(): void
    {
        Links::factory()->create(['is_active' => 0]);

        $response = $this->getJson('/api/v1/links');

        $this->assertSame(
            [$this->link->id],
            array_map('intval', array_column($response->json('data'), 'id'))
        );
    }

    #[Test]
    public function show_returns_404_for_an_unpublished_link(): void
    {
        $unpublished = Links::factory()->create(['is_active' => 0]);

        $this->getJson("/api/v1/links/{$unpublished->id}")->assertStatus(404);
    }

    #[Test]
    public function a_non_numeric_identifier_is_not_a_server_error(): void
    {
        $this->getJson('/api/v1/links/abc')->assertStatus(404);
    }

    #[Test]
    public function the_endpoints_require_authentication(): void
    {
        $this->refreshApplication();

        $this->getJson('/api/v1/links')->assertStatus(401);
        $this->getJson('/api/v1/links/1')->assertStatus(401);
    }
}
