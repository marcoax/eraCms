<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\AdminFormFieldsProcessor;
use App\Models\AdminUser;
use App\Models\News;
use App\Models\NewsTranslation;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AdminFormFieldsProcessorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'it', 'app.locales' => ['it' => 'Italiano', 'en' => 'English']]);
        app()->setLocale('it');
        // Legacy required columns are not exposed by the admin field spec.
        News::creating(function (News $news): void {
            $news->domain ??= 'Test';
        });
        NewsTranslation::creating(function (NewsTranslation $translation): void {
            $translation->created_by ??= 1;
            $translation->update_by ??= 1;
        });
    }

    #[DataProvider('saveEntrances')]
    public function test_translation_failure_rolls_back_records_relations_and_translations(string $route, bool $create): void
    {
        $this->signIn();
        $news = News::factory()->create(['sort' => 3, 'it' => ['title' => 'Originale'], 'en' => ['title' => 'Original']]);
        $oldTag = Tag::factory()->create();
        $newTag = Tag::factory()->create();
        $news->tags()->attach($oldTag);
        NewsTranslation::saving(function (NewsTranslation $translation): void {
            if ($translation->locale === 'en' && $translation->title === 'Updated') {
                throw new RuntimeException('Translation write failed');
            }
        });

        $response = $this->postJson(route($route, ['section' => 'news', 'model' => 'news', 'id' => $news->id]), [
            'title' => 'Aggiornato', 'title_en' => 'Updated', 'published_at' => '05-09-2026',
            'sort' => 9, 'tag' => [$newTag->id],
        ]);

        $response->assertStatus(500);
        $this->assertDatabaseCount('news', 1);
        $this->assertDatabaseHas('news', ['id' => $news->id, 'sort' => 3]);
        $this->assertDatabaseHas('news_tag', ['news_id' => $news->id, 'tag_id' => $oldTag->id]);
        $this->assertDatabaseMissing('news_tag', ['tag_id' => $newTag->id]);
        $this->assertDatabaseHas('news_translations', ['news_id' => $news->id, 'locale' => 'it', 'title' => 'Originale']);
        $this->assertDatabaseHas('news_translations', ['news_id' => $news->id, 'locale' => 'en', 'title' => 'Original']);
        $this->assertDatabaseCount('news_translations', 2);
    }

    #[DataProvider('saveEntrances')]
    public function test_successful_save_commits_records_relations_and_translations(string $route, bool $create): void
    {
        $this->signIn();
        $news = News::factory()->create();
        $tag = Tag::factory()->create();

        $response = $this->postJson(route($route, ['section' => 'news', 'model' => 'news', 'id' => $news->id]), [
            'title' => 'Aggiornato', 'title_en' => 'Updated', 'published_at' => '05-09-2026',
            'sort' => 9, 'tag' => [$tag->id],
        ]);

        $response->assertStatus(in_array($route, ['admin_store', 'admin_update'], true) ? 302 : 200);
        $saved = $create ? News::query()->latest('id')->firstOrFail() : $news;
        $this->assertDatabaseHas('news', ['id' => $saved->id, 'sort' => 9]);
        $this->assertDatabaseHas('news_tag', ['news_id' => $saved->id, 'tag_id' => $tag->id]);
        $this->assertDatabaseHas('news_translations', ['news_id' => $saved->id, 'locale' => 'it', 'title' => 'Aggiornato']);
        $this->assertDatabaseHas('news_translations', ['news_id' => $saved->id, 'locale' => 'en', 'title' => 'Updated']);
    }

    public function test_translated_attributes_left_out_of_the_request_keep_their_value_in_every_locale(): void
    {
        $this->signIn();
        $news = News::factory()->create([
            'it' => ['title' => 'Originale', 'seo_title' => 'SEO italiano'],
            'en' => ['title' => 'Original', 'seo_title' => 'English SEO'],
        ]);

        $this->postJson(route('admin.crud.update', ['section' => 'news', 'model' => 'news', 'id' => $news->id]), [
            'title' => 'Aggiornato', 'title_en' => 'Updated', 'published_at' => '05-09-2026', 'sort' => 9,
        ])->assertOk();

        $this->assertDatabaseHas('news_translations', ['news_id' => $news->id, 'locale' => 'it', 'title' => 'Aggiornato', 'seo_title' => 'SEO italiano']);
        $this->assertDatabaseHas('news_translations', ['news_id' => $news->id, 'locale' => 'en', 'title' => 'Updated', 'seo_title' => 'English SEO']);
    }

    public function test_a_translated_attribute_submitted_empty_is_cleared_in_its_locale_only(): void
    {
        $this->signIn();
        $news = News::factory()->create([
            'it' => ['title' => 'Originale', 'seo_title' => 'SEO italiano'],
            'en' => ['title' => 'Original', 'seo_title' => 'English SEO'],
        ]);

        $this->postJson(route('admin.crud.update', ['section' => 'news', 'model' => 'news', 'id' => $news->id]), [
            'title' => 'Originale', 'title_en' => 'Original', 'published_at' => '05-09-2026', 'sort' => 9,
            'seo_title' => '',
        ])->assertOk();

        $this->assertDatabaseHas('news_translations', ['news_id' => $news->id, 'locale' => 'it', 'seo_title' => null]);
        $this->assertDatabaseHas('news_translations', ['news_id' => $news->id, 'locale' => 'en', 'seo_title' => 'English SEO']);
    }

    public function test_translated_slugs_use_each_attributes_configuration(): void
    {
        $this->signIn();
        $news = News::factory()->make();
        $news->sluggable = [
            'slug' => ['field' => 'title', 'updatable' => false, 'translatable' => true],
            'subtitle' => ['field' => 'description', 'updatable' => true, 'translatable' => true],
        ];
        $request = Request::create('/', 'POST', [
            'title' => 'Titolo italiano', 'title_en' => 'English title',
            'description' => 'Descrizione italiana', 'description_en' => 'English description',
            'slug' => 'slug-manuale', 'slug_en' => '',
            'subtitle' => 'Da sostituire', 'subtitle_en' => 'Replace this',
        ]);

        (new AdminFormFieldsProcessor($request))->requestFieldHandler($news);

        $this->assertDatabaseHas('news_translations', [
            'news_id' => $news->id, 'locale' => 'it',
            'slug' => 'slug-manuale', 'subtitle' => 'descrizione-italiana',
        ]);
        $this->assertDatabaseHas('news_translations', [
            'news_id' => $news->id, 'locale' => 'en',
            'slug' => 'english-title', 'subtitle' => 'english-description',
        ]);
    }

    public function test_saving_a_cachable_model_drops_the_cache(): void
    {
        Cache::store('file')->put('settings_key', 'stale', 60);
        $setting = Setting::factory()->create();
        $request = Request::create('/', 'POST', ['key' => 'site_title', 'value' => 'Nuovo titolo']);

        (new AdminFormFieldsProcessor($request))->requestFieldHandler($setting);

        $this->assertDatabaseHas('settings', ['id' => $setting->id, 'value' => 'Nuovo titolo']);
        $this->assertFalse(Cache::store('file')->has('settings_key'));
    }

    public function test_translated_media_uses_the_requested_locale_and_preserves_existing_files(): void
    {
        Storage::fake('media');
        $news = $this->translatedMediaNews();
        $request = Request::create('/', 'POST', [], [], [
            'title' => UploadedFile::fake()->image('italiano.jpg'),
            'title_en' => UploadedFile::fake()->image('english.jpg'),
        ]);
        $this->app->instance('request', $request);

        (new AdminFormFieldsProcessor($request))->requestFieldHandler($news);
        $emptyRequest = Request::create('/', 'POST');
        $this->app->instance('request', $emptyRequest);
        (new AdminFormFieldsProcessor($emptyRequest))->requestFieldHandler($news);

        $this->assertDatabaseHas('news_translations', ['news_id' => $news->id, 'locale' => 'it', 'title' => 'italiano.jpg']);
        $this->assertDatabaseHas('news_translations', ['news_id' => $news->id, 'locale' => 'en', 'title' => 'english.jpg']);
        Storage::disk('media')->assertExists(['test/italiano.jpg', 'test/english.jpg']);
    }

    public function test_database_rollback_leaves_an_already_uploaded_file_on_disk(): void
    {
        Storage::fake('media');
        $news = $this->translatedMediaNews();
        $request = Request::create('/', 'POST', [], [], ['title' => UploadedFile::fake()->image('italiano.jpg')]);
        $this->app->instance('request', $request);
        NewsTranslation::saving(function (NewsTranslation $translation): void {
            if ($translation->locale === 'en') {
                throw new RuntimeException('Translation write failed');
            }
        });

        try {
            (new AdminFormFieldsProcessor($request))->requestFieldHandler($news);
            $this->fail('The translation failure must propagate.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Translation write failed', $exception->getMessage());
        }

        $this->assertDatabaseCount('news', 0);
        $this->assertDatabaseCount('news_translations', 0);
        Storage::disk('media')->assertExists('test/italiano.jpg');
    }

    public static function saveEntrances(): array
    {
        return [
            'admin create' => ['admin_store', true],
            'admin update' => ['admin_update', false],
            'API create' => ['admin.crud.create', true],
            'API update' => ['admin.crud.update', false],
        ];
    }

    private function signIn(): void
    {
        $user = AdminUser::factory()->create(['locale' => 'it']);
        $user->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 1]));
        $this->actingAs($user, 'admin');
    }

    private function translatedMediaNews(): News
    {
        return new class extends News
        {
            protected $table = 'news';

            protected $attributes = ['domain' => 'Test', 'published_at' => '2026-09-05'];

            public $translationModel = NewsTranslation::class;

            public $translationForeignKey = 'news_id';

            public array $translatedAttributes = ['title'];

            public array $sluggable = [];

            public function getFieldSpec(): array
            {
                return ['title' => ['type' => 'media', 'disk' => 'media', 'folder' => 'test']];
            }
        };
    }
}
