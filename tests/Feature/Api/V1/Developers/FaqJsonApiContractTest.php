<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * JSON:API contract for faqs, mirroring the one agreed for news.
 */
class FaqJsonApiContractTest extends TestCase
{
    use RefreshDatabase;

    private Faq $faq;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        $this->faq = Faq::factory()->create(['is_active' => 1, 'sort' => 3]);
    }

    #[Test]
    public function show_returns_a_json_api_document(): void
    {
        $response = $this->getJson(route('developer.faqs.show', $this->faq->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');

        $response->assertJsonPath('data.type', 'faqs');
        $response->assertJsonPath('data.id', (string) $this->faq->id);
        $response->assertJsonPath('jsonapi.version', '1.1');
    }

    #[Test]
    public function the_attributes_are_the_agreed_whitelist(): void
    {
        $response = $this->getJson(route('developer.faqs.show', $this->faq->id));

        $this->assertSame([
            'title', 'description', 'seo_title', 'seo_description',
            'slug', 'image', 'thumbnail', 'is_active',
            'created_at', 'updated_at',
        ], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function no_relationships_are_declared(): void
    {
        $response = $this->getJson(route('developer.faqs.show', $this->faq->id).'?include=media');

        $response->assertStatus(200);
        $response->assertJsonMissingPath('data.relationships');
        $response->assertJsonMissingPath('included');
    }

    #[Test]
    public function sparse_fieldsets_narrow_the_attributes(): void
    {
        $response = $this->getJson(route('developer.faqs.show', $this->faq->id).'?fields[faqs]=title,slug');

        $this->assertSame(['title', 'slug'], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function index_paginates_and_keeps_the_locale_meta(): void
    {
        Faq::factory()->count(2)->create(['is_active' => 1]);

        $response = $this->getJson(route('developer.faqs.index'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('data.0.type', 'faqs');
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.per_page', 10);
        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']]);
    }
}
