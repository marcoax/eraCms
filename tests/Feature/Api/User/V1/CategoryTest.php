<?php

namespace Tests\Feature\Api\User\V1;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Testing\Fluent\AssertableJson;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UserHelper;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;
    use UserHelper;
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        // Categories moved out of the public `services/` prefix and now sit
        // behind `auth:sanctum` with the other content types.
        Sanctum::actingAs(User::factory()->create());
    }

    #[Test]
    public function its_possible_fetch_category_list_with_the_correct_payload()
    {

        Category::factory(1)->create();
        $category = Category::orderBy('id')->first();
        $response = $this->getJson(route('developer.categories.index'));
        $response->assertStatus(200);
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.available_locales', ['en', 'it']);

        $response->assertJson(fn (AssertableJson $json) => $json->has('data')->etc()
            ->missing('message')
        );

        // Collateral endpoint of the CategoryResource conversion (R16): the
        // payload is now a JSON:API document, identity outside `attributes`.
        $response->assertJsonPath('data.0.type', 'categories');
        $response->assertJsonPath('data.0.id', (string) $category->id);
        $this->assertSame([
            'slug', 'title', 'seo_title', 'seo_description',
            'image', 'thumbnail', 'is_active',
        ], array_keys($response->json('data.0.attributes')));
        $response->assertJsonPath('data.0.attributes.title', $category->title);
        $response->assertJsonPath('data.0.attributes.slug', $category->slug);
        $response->assertJsonPath('data.0.attributes.image', $category->getImageUrl());
        $response->assertJsonMissingPath('data.0.attributes.id');
        $response->assertJsonMissingPath('data.0.attributes.parent_id');
    }

    #[Test]
    public function index_hides_unpublished_categories(): void
    {
        $published = Category::factory()->create(['is_active' => 1]);
        Category::factory()->create(['is_active' => 0]);

        $response = $this->getJson(route('developer.categories.index'));

        $response->assertStatus(200);
        $this->assertSame([$published->id], $this->idsFrom($response->json('data')));
    }

    #[Test]
    public function index_hides_categories_without_content_in_the_negotiated_locale(): void
    {
        Category::factory()->create(['is_active' => 1]);

        $response = $this->getJson(
            route('developer.categories.index'),
            ['Accept-Language' => 'it']
        );

        $response->assertStatus(200);
        $response->assertJsonPath('meta.locale', 'it');
        $this->assertSame([], $this->idsFrom($response->json('data')));
    }

    #[Test]
    public function show_resolves_the_requested_slug(): void
    {
        Category::factory()->create(['slug' => 'first-category']);
        $requested = Category::factory()->create(['slug' => 'second-category']);

        $response = $this->getJson(route('developer.categories.show', 'second-category'));

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', (string) $requested->id);
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.available_locales', ['en', 'it']);
    }

    #[Test]
    public function show_returns_a_json_api_404_for_an_unpublished_category(): void
    {
        Category::factory()->create([
            'is_active' => 0,
            'slug' => 'draft-category',
        ]);

        $response = $this->getJson(route('developer.categories.show', 'draft-category'));

        $response->assertStatus(404);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('errors.0.status', '404');
        $response->assertJsonMissingPath('data');
    }

    #[Test]
    public function show_returns_a_json_api_404_without_content_in_the_negotiated_locale(): void
    {
        Category::factory()->create(['slug' => 'english-only-category']);

        $response = $this->getJson(
            route('developer.categories.show', 'english-only-category'),
            ['Accept-Language' => 'it']
        );

        $response->assertStatus(404);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('errors.0.status', '404');
        $response->assertJsonMissingPath('data');
    }

    /**
     * @param  array<int, array<string, mixed>>  $data
     * @return array<int, int>
     */
    private function idsFrom(array $data): array
    {
        return array_map(static fn (array $item): int => (int) $item['id'], $data);
    }
}
