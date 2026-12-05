<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * JSON:API contract for articles, mirroring the one agreed for news.
 * Visibility rules live in ArticleVisibilityTest.
 */
class ArticleJsonApiContractTest extends TestCase
{
    use RefreshDatabase;

    private Article $article;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        $this->article = Article::factory()->create(['is_active' => 1]);
    }

    #[Test]
    public function show_returns_a_json_api_document(): void
    {
        $response = $this->getJson(route('developer.articles.show', $this->article->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');

        $response->assertJsonPath('data.type', 'articles');
        $response->assertJsonPath('data.id', (string) $this->article->id);
        $response->assertJsonPath('jsonapi.version', '1.1');
    }

    #[Test]
    public function the_attributes_are_the_agreed_whitelist(): void
    {
        $response = $this->getJson(route('developer.articles.show', $this->article->id));

        // `sub_title` deliberately differs from the model's `subtitle` and from
        // the member news serves for the same concept. It is the agreed name.
        $this->assertSame([
            'title', 'sub_title', 'abstract', 'description', 'seo_title', 'seo_description', 'parent_id',
            'slug', 'doc', 'image', 'thumbnail', 'is_active',
            'created_at', 'updated_at',
        ], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function an_article_without_an_attached_document_reports_null(): void
    {
        $response = $this->getJson(route('developer.articles.show', $this->article->id));

        $response->assertJsonPath('data.attributes.doc', null);
    }

    #[Test]
    public function relationships_are_absent_until_the_client_asks_for_them(): void
    {
        Article::factory()->create(['is_active' => 1, 'parent_id' => $this->article->id]);

        $response = $this->getJson(route('developer.articles.show', $this->article->id));

        $response->assertJsonMissingPath('data.relationships');
        $response->assertJsonMissingPath('included');
    }

    #[Test]
    public function children_are_served_on_request(): void
    {
        $child = Article::factory()->create(['is_active' => 1, 'parent_id' => $this->article->id]);

        $response = $this->getJson(route('developer.articles.show', $this->article->id).'?include=children');

        $response->assertJsonPath('data.relationships.children.data.0.type', 'articles');
        $response->assertJsonPath('data.relationships.children.data.0.id', (string) $child->id);
        $response->assertJsonPath('included.0.type', 'articles');
        $response->assertJsonPath('included.0.id', (string) $child->id);
    }

    #[Test]
    public function sparse_fieldsets_narrow_the_attributes(): void
    {
        $response = $this->getJson(route('developer.articles.show', $this->article->id).'?fields[articles]=title,slug');

        $this->assertSame(['title', 'slug'], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function index_paginates_and_keeps_the_locale_meta(): void
    {
        Article::factory()->count(2)->create(['is_active' => 1]);

        $response = $this->getJson(route('developer.articles.index'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('data.0.type', 'articles');
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.per_page', 10);
        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']]);
    }
}
