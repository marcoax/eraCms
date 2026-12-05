<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Media;
use App\Models\News;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NewsJsonApiContractTest extends TestCase
{
    use RefreshDatabase;

    private News $news;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        $this->news = News::factory()->create([
            'is_active' => 1,
            'published_at' => '2026-07-01',
            'video' => 'https://example.test/video',
            'sort' => 3,
        ]);
    }

    #[Test]
    public function show_returns_a_json_api_document(): void
    {
        $response = $this->getJson("/api/v1/news/{$this->news->id}");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');

        $response->assertJsonPath('data.type', 'news');
        $response->assertJsonPath('data.id', (string) $this->news->id);
        $response->assertJsonPath('jsonapi.version', '1.1');
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.available_locales', ['en', 'it']);
    }

    #[Test]
    public function the_attributes_are_the_agreed_whitelist(): void
    {
        $response = $this->getJson("/api/v1/news/{$this->news->id}");

        $this->assertSame([
            'title', 'subtitle', 'description', 'slug',
            'seo_title', 'seo_description',
            'published_at', 'video', 'doc',
            'abstract', 'image', 'thumbnail', 'link', 'is_active', 'sort',
            'created_at', 'updated_at',
        ], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function dates_are_iso_8601_calendar_dates(): void
    {
        $response = $this->getJson("/api/v1/news/{$this->news->id}");

        $response->assertJsonPath('data.attributes.published_at', '2026-07-01');
    }

    #[Test]
    public function a_news_without_an_attached_document_reports_null(): void
    {
        $response = $this->getJson("/api/v1/news/{$this->news->id}");

        $response->assertJsonPath('data.attributes.doc', null);
    }

    #[Test]
    public function relationships_are_absent_until_the_client_asks_for_them(): void
    {
        $this->news->tags()->attach(Tag::factory()->create());

        $response = $this->getJson("/api/v1/news/{$this->news->id}");

        $response->assertJsonMissingPath('data.relationships');
        $response->assertJsonMissingPath('included');
    }

    #[Test]
    public function included_relationships_are_served_on_request(): void
    {
        $tag = Tag::factory()->create();
        $this->news->tags()->attach($tag);

        $response = $this->getJson("/api/v1/news/{$this->news->id}?include=tags");

        $response->assertJsonPath('data.relationships.tags.data.0.type', 'tags');
        $response->assertJsonPath('data.relationships.tags.data.0.id', (string) $tag->id);
        $response->assertJsonPath('included.0.type', 'tags');
        $response->assertJsonPath('included.0.id', (string) $tag->id);
    }

    #[Test]
    public function the_image_is_a_relationship_with_the_media_contract(): void
    {
        Storage::fake('media');
        Storage::fake('images_cache');
        Storage::disk('media')->put('images/foto.jpg', UploadedFile::fake()->image('foto.jpg')->get());
        $this->app->usePublicPath(Storage::disk('media')->path(''));
        config(['eraCms.admin.path.assets' => '', 'eraCms.admin.path.img_repository' => 'images/']);
        $media = Media::factory()->create([
            'model_id' => $this->news->id,
            'file_name' => 'foto.jpg',
        ]);

        $translation = $media->translateOrNew('en');
        $translation->title = 'Copertina';
        $translation->description = 'Descrizione';
        $media->save();

        $this->news->image_media_id = $media->id;
        $this->news->save();

        $response = $this->getJson("/api/v1/news/{$this->news->id}?include=imageMedia");

        $response->assertJsonPath('data.relationships.imageMedia.data.type', 'media');
        $response->assertJsonPath('data.relationships.imageMedia.data.id', (string) $media->id);
        $this->assertSame(
            ['url', 'alt', 'title', 'description', 'collection_name'],
            array_keys($response->json('included.0.attributes'))
        );
        $response->assertJsonPath('included.0.attributes.title', 'Copertina');
        $response->assertJsonPath('included.0.attributes.url', asset('images/foto.jpg'));
    }

    #[Test]
    public function media_urls_stay_absolute_when_the_asset_origin_is_relative(): void
    {
        // ASSET_URL=/ as the container hands it over: useAssetOrigin() would normalise '/' away
        (fn () => $this->assetRoot = '/')->call(URL::getFacadeRoot());
        Storage::fake('media');
        Storage::fake('images_cache');
        Storage::disk('media')->put('images/foto.jpg', UploadedFile::fake()->image('foto.jpg')->get());
        $this->app->usePublicPath(Storage::disk('media')->path(''));
        config(['eraCms.admin.path.assets' => '', 'eraCms.admin.path.img_repository' => 'images/']);
        $media = Media::factory()->create(['model_id' => $this->news->id, 'file_name' => 'foto.jpg']);
        $this->news->image_media_id = $media->id;
        $this->news->doc = 'listino.pdf';
        $this->news->save();

        $response = $this->getJson("/api/v1/news/{$this->news->id}?include=imageMedia");

        $root = url('/');
        $this->assertStringStartsWith($root.'/', $response->json('data.attributes.image'));
        $this->assertStringStartsWith($root.'/', $response->json('data.attributes.thumbnail'));
        $this->assertStringStartsWith($root.'/', $response->json('data.attributes.doc'));
        $response->assertJsonPath('included.0.attributes.url', $root.'/images/foto.jpg');
    }

    #[Test]
    public function the_thumbnail_is_served_without_include_and_is_null_without_an_image(): void
    {
        $response = $this->getJson("/api/v1/news/{$this->news->id}");

        $response->assertJsonPath('data.attributes.thumbnail', null);

        $media = Media::factory()->create([
            'model_id' => $this->news->id,
            'file_name' => 'foto.jpg',
        ]);

        $this->news->image_media_id = $media->id;
        $this->news->save();

        $response = $this->getJson("/api/v1/news/{$this->news->id}");

        $this->assertIsString($response->json('data.attributes.thumbnail'));
        $response->assertJsonMissingPath('included');
    }

    #[Test]
    public function included_stops_at_the_first_level(): void
    {
        $this->news->tags()->attach(Tag::factory()->create());

        $response = $this->getJson("/api/v1/news/{$this->news->id}?include=tags.news");

        $this->assertSame(['tags'], array_unique(array_column($response->json('included'), 'type')));
    }

    #[Test]
    public function sparse_fieldsets_narrow_the_attributes(): void
    {
        $response = $this->getJson("/api/v1/news/{$this->news->id}?fields[news]=title,slug");

        $this->assertSame(['title', 'slug'], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function index_paginates_and_keeps_the_locale_meta(): void
    {
        News::factory()->count(2)->create(['is_active' => 1, 'published_at' => now()->subDay()]);

        $response = $this->getJson('/api/v1/news');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('data.0.type', 'news');
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.per_page', 10);
        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']]);
    }
}
