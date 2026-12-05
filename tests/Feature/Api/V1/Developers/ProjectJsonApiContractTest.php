<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProjectJsonApiContractTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        $this->project = Project::factory()->create([
            'is_active' => 1,
            'sort' => 3,
        ]);
    }

    #[Test]
    public function show_returns_a_json_api_document(): void
    {
        $response = $this->getJson("/api/v1/projects/{$this->project->id}");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');

        $response->assertJsonPath('data.type', 'projects');
        $response->assertJsonPath('data.id', (string) $this->project->id);
        $response->assertJsonPath('jsonapi.version', '1.1');
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.available_locales', ['en', 'it']);
    }

    #[Test]
    public function the_attributes_are_the_agreed_whitelist(): void
    {
        $response = $this->getJson("/api/v1/projects/{$this->project->id}");

        $this->assertSame([
            'title', 'subtitle', 'description', 'abstract',
            'slug', 'permalink',
            'seo_title', 'seo_description',
            'video', 'doc', 'image', 'thumbnail', 'is_active', 'sort',
            'created_at', 'updated_at',
        ], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function the_identifier_is_never_an_attribute(): void
    {
        $response = $this->getJson("/api/v1/projects/{$this->project->id}");

        $response->assertJsonMissingPath('data.attributes.id');
        $response->assertJsonMissingPath('data.attributes.type');
        $response->assertJsonMissingPath('data.attributes.category_id');
    }

    #[Test]
    public function a_project_without_an_attached_document_reports_null(): void
    {
        $response = $this->getJson("/api/v1/projects/{$this->project->id}");

        $response->assertJsonPath('data.attributes.doc', null);
    }

    #[Test]
    public function the_thumbnail_is_null_without_an_image(): void
    {
        $response = $this->getJson("/api/v1/projects/{$this->project->id}");

        $response->assertJsonPath('data.attributes.thumbnail', null);
    }

    #[Test]
    public function relationships_are_absent_until_the_client_asks_for_them(): void
    {
        $this->project->tags()->attach(Tag::factory()->create());

        $response = $this->getJson("/api/v1/projects/{$this->project->id}");

        $response->assertJsonMissingPath('data.relationships');
        $response->assertJsonMissingPath('included');
    }

    #[Test]
    public function included_relationships_are_served_on_request(): void
    {
        $tag = Tag::factory()->create();
        $this->project->tags()->attach($tag);

        $response = $this->getJson("/api/v1/projects/{$this->project->id}?include=tags");

        $response->assertJsonPath('data.relationships.tags.data.0.type', 'tags');
        $response->assertJsonPath('data.relationships.tags.data.0.id', (string) $tag->id);
        $response->assertJsonPath('included.0.type', 'tags');
        $response->assertJsonPath('included.0.id', (string) $tag->id);
    }

    #[Test]
    public function an_unknown_nested_include_is_ignored(): void
    {
        $tag = Tag::factory()->create();
        $this->project->tags()->attach($tag);

        $response = $this->getJson(
            "/api/v1/projects/{$this->project->id}?include=tags.notADeclaredRelation"
        );

        $response->assertStatus(200);
        $response->assertJsonPath('data.relationships.tags.data.0.id', (string) $tag->id);
        $response->assertJsonPath('included.0.id', (string) $tag->id);
        $this->assertSame(['tags'], array_column($response->json('included'), 'type'));
    }

    #[Test]
    public function sparse_fieldsets_narrow_the_attributes(): void
    {
        $response = $this->getJson("/api/v1/projects/{$this->project->id}?fields[projects]=title,slug");

        $this->assertSame(['title', 'slug'], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function index_paginates_and_keeps_the_locale_meta(): void
    {
        Project::factory()->count(2)->create(['is_active' => 1]);

        $response = $this->getJson('/api/v1/projects');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('data.0.type', 'projects');
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.per_page', 10);
        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']]);
    }

    #[Test]
    public function index_hides_unpublished_projects(): void
    {
        Project::factory()->create(['is_active' => 0]);

        $response = $this->getJson('/api/v1/projects');

        $response->assertStatus(200);
        $this->assertSame([$this->project->id], array_map('intval', array_column($response->json('data'), 'id')));
    }

    #[Test]
    public function show_returns_404_for_an_unpublished_project(): void
    {
        $unpublished = Project::factory()->create(['is_active' => 0]);

        $this->getJson("/api/v1/projects/{$unpublished->id}")->assertStatus(404);
    }

    #[Test]
    public function show_returns_404_for_a_missing_id(): void
    {
        $this->getJson('/api/v1/projects/99999')->assertStatus(404);
    }

    #[Test]
    public function the_endpoints_require_authentication(): void
    {
        $this->refreshApplication();

        $this->getJson('/api/v1/projects')->assertStatus(401);
        $this->getJson('/api/v1/projects/1')->assertStatus(401);
    }
}
