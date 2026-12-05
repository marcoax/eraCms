<?php

namespace Tests\Feature\Admin;

use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentPool;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\News;
use App\Models\NewsTranslation;
use App\Models\Project;
use App\Models\ProjectTranslation;
use App\Models\Role;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

/**
 * The Placeholder Content endpoints: the form fill of empty required text fields in
 * every locale, and the list's unpublished items, open only with the Setting on, on
 * a configured section, to the configured roles.
 */
class AdminApiPlaceholderContentTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    private AdminUser $adminUser;

    private string $poolPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = $this->adminWithRole('admin');
        $this->createSetting('admin:placeholder_content', '1');
        Config::set('eraCms.admin.list.section.articles.placeholder_content.fields', []);
        $this->poolPath = sys_get_temp_dir().'/placeholder-content-'.uniqid();
        $this->app->instance(PlaceholderContentPool::class, new PlaceholderContentPool($this->poolPath));
        $this->writePool('en', ['Morning tide', 'Quiet harbour'], ['One two three four five six seven eight nine ten']);
        $this->writePool('it', ['Marea del mattino', 'Porto tranquillo'], ['Uno due tre quattro cinque sei sette otto nove dieci']);
        // SQLite enforces the NOT NULL columns the admin form never sends; MySQL, not strict, stores a blank.
        Article::creating(fn (Article $article) => $article->domain ??= '');
        News::creating(fn (News $news) => $news->domain ??= '');
        Project::creating(function (Project $project): void {
            $project->setRawAttributes(['title' => '', 'created_by' => 0, ...$project->getAttributes()]);
        });
        foreach ([NewsTranslation::class, ProjectTranslation::class] as $translationClass) {
            $translationClass::creating(function (NewsTranslation|ProjectTranslation $translation): void {
                $translation->created_by ??= 0;
                $translation->update_by ??= 0;
            });
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->poolPath);
        $this->flushSettingsCache();

        parent::tearDown();
    }

    #[Test]
    public function the_form_fill_answers_the_empty_required_fields_in_every_locale_and_leaves_filled_ones_out(): void
    {
        $response = $this->fill(['values' => ['title' => '', 'title_it' => 'Già scritto']]);

        $response->assertOk();
        $values = $response->json('data.values');
        $this->assertSame(['title'], array_keys($values));
        $this->assertStringStartsWith('Lorem ipsum', $values['title']);

        $both = $this->fill(['values' => ['title' => '<p>&nbsp;</p>']])->assertOk()->json('data.values');
        $this->assertEqualsCanonicalizing(['title', 'title_it'], array_keys($both));
    }

    #[Test]
    public function the_optional_fields_a_section_lists_are_filled_too_and_the_others_stay_empty(): void
    {
        Config::set('eraCms.admin.list.section.articles.placeholder_content.fields', ['subtitle', 'description']);

        $values = $this->fill(['values' => ['subtitle' => 'Già scritto']])->assertOk()->json('data.values');

        $this->assertEqualsCanonicalizing(['title', 'title_it', 'subtitle_it', 'description', 'description_it'], array_keys($values));
        $this->assertArrayNotHasKey('abstract', $values);
    }

    #[Test]
    public function long_fields_take_the_words_of_the_size_and_small_fields_always_take_the_small_size(): void
    {
        $this->enablePaymentMethods();
        Config::set('eraCms.admin.placeholder_content.sizes', ['small' => 4, 'medium' => 12, 'large' => 30]);

        $values = $this->fill(['section' => 'paymentmethods', 'size' => 'large'])->assertOk()->json('data.values');

        $this->assertSame(30, str_word_count(strip_tags($values['description'])));
        $this->assertStringStartsWith('<p>Lorem ipsum', $values['description']);
        $this->assertArrayHasKey('description_it', $values);
        $this->assertArrayHasKey('code', $values);
        $this->assertArrayNotHasKey('code_it', $values);
        $this->assertArrayNotHasKey('note', $values);

        Config::set('eraCms.admin.placeholder_content.small_fields', ['description']);
        $small = $this->fill(['section' => 'paymentmethods', 'size' => 'large'])->assertOk()->json('data.values');
        $this->assertSame(4, str_word_count(strip_tags($small['description'])));
    }

    #[Test]
    public function short_fields_without_a_max_rule_stay_within_the_configured_length(): void
    {
        $this->enablePaymentMethods();
        Config::set('eraCms.admin.placeholder_content.short_max_length', 16);

        $values = $this->fill([
            'section' => 'paymentmethods',
            'values' => ['description' => 'Existing description', 'description_it' => 'Descrizione esistente'],
        ])->assertOk()->json('data.values');

        $this->assertArrayHasKey('code', $values);
        foreach ($values as $value) {
            $this->assertLessThanOrEqual(16, mb_strlen($value));
        }
    }

    #[Test]
    public function a_locale_without_its_own_pool_falls_back_to_the_app_locale(): void
    {
        $this->writePool('en', ['Morning tide'], ['One two three four five six seven eight nine ten']);
        File::delete($this->poolPath.'/it.php');

        $values = $this->fill()->assertOk()->json('data.values');

        $this->assertMatchesRegularExpression('/Morning tide|Quiet harbour/', $values['title_it']);
    }

    #[Test]
    public function a_missing_pool_names_the_command_to_run(): void
    {
        File::deleteDirectory($this->poolPath);
        $this->withoutExceptionHandling();

        $this->expectExceptionMessage('eracms:placeholder-content-pool');

        $this->fill();
    }

    #[Test]
    public function the_setting_off_refuses_the_endpoints_and_hides_the_button(): void
    {
        $this->assertStringContainsString('placeholder-content-button', $this->editPage()->getContent());

        Setting::query()->where('key', 'admin:placeholder_content')->update(['value' => '0']);
        $this->flushSettingsCache();

        $this->fill()->assertNotFound();
        $this->item()->assertNotFound();
        $this->assertStringNotContainsString('placeholder-content-button', $this->editPage()->getContent());
        $this->assertNull($this->listData()->json('data.placeholderContent'));
    }

    #[Test]
    public function a_section_left_out_of_the_config_is_refused(): void
    {
        Config::set('eraCms.admin.list.section.articles.placeholder_content', null);

        $this->fill()->assertForbidden();
        $this->item()->assertForbidden();
        $this->assertStringNotContainsString('placeholder-content-button', $this->editPage()->getContent());
    }

    #[Test]
    public function a_role_outside_the_config_is_refused_and_sees_no_button(): void
    {
        $this->adminUser = $this->adminWithRole('user');

        $this->fill()->assertForbidden();
        $this->item()->assertForbidden();
        $this->assertStringNotContainsString('placeholder-content-button', $this->editPage()->getContent());
        $this->assertNull($this->listData()->json('data.placeholderContent'));
    }

    #[Test]
    public function the_list_data_offers_the_dialog_with_the_configured_quantities(): void
    {
        $this->listData()
            ->assertJsonPath('data.placeholderContent.quantities', [5, 10, 15])
            ->assertJsonPath('data.placeholderContent.defaultSize', 'medium');
    }

    #[Test]
    public function a_list_item_is_saved_unpublished_in_every_locale_with_distinct_titles_and_slugs(): void
    {
        foreach (range(1, 3) as $ignored) {
            $this->item(['section' => 'news'])->assertCreated()->assertJsonStructure(['data' => ['id']]);
        }

        $items = News::query()->with('translations')->get();
        $this->assertCount(3, $items);

        foreach (['en', 'it'] as $locale) {
            $translations = $items->map(fn (News $news) => $news->translate($locale));
            $this->assertCount(3, $translations->filter());
            $this->assertCount(3, $translations->pluck('title')->unique());
        }
        // News slugs are not translatable: the admin write path slugs the default locale only.
        $this->assertCount(3, $items->map(fn (News $news) => $news->translate('en')?->slug)->filter()->unique());

        foreach ($items as $news) {
            $this->assertSame(0, (int) $news->is_active);
            $this->assertNull($news->published_at);
        }
    }

    #[Test]
    public function list_items_of_sections_with_translated_slugs_get_a_distinct_slug_in_every_locale(): void
    {
        foreach (['articles' => Article::class, 'projects' => Project::class] as $section => $modelClass) {
            foreach (range(1, 2) as $ignored) {
                $this->item(['section' => $section])->assertCreated();
            }

            $items = $modelClass::query()->with('translations')->get();
            $this->assertCount(2, $items, $section);

            foreach (['en', 'it'] as $locale) {
                $slugs = $items->map(fn (Article|Project $item) => $item->translate($locale)?->slug);
                $this->assertCount(2, $slugs->filter()->unique(), "{$section} {$locale}");
            }
        }
    }

    #[Test]
    public function a_list_item_whose_slug_is_taken_gets_the_numbered_suffix(): void
    {
        $this->writePool('en', ['Morning tide'], ['One two three four five six seven eight nine ten']);
        $existing = Article::factory()->create(['title' => 'Another title']);
        $existing->translate('en')->forceFill(['slug' => 'lorem-ipsum-morning-tide'])->save();

        $id = $this->item()->assertCreated()->json('data.id');

        $this->assertSame('lorem-ipsum-morning-tide-1', Article::query()->findOrFail($id)->translate('en')->slug);
    }

    #[Test]
    public function a_section_that_does_not_allow_creating_refuses_list_items(): void
    {
        Config::set('eraCms.admin.list.section.articles.actions.create', 0);
        Config::set('eraCms.admin.list.section.articles.actions.create-modal', 0);

        $this->item()->assertForbidden();
        $this->assertSame(0, Article::query()->count());
        $this->assertNull($this->listData()->json('data.placeholderContent'));
    }

    #[Test]
    public function a_read_only_section_refuses_list_items(): void
    {
        Config::set('eraCms.admin.list.section.articles.read_only', true);

        $this->item()->assertForbidden();
        $this->assertSame(0, Article::query()->count());
    }

    #[Test]
    public function a_failed_item_saves_nothing_and_keeps_the_items_already_saved(): void
    {
        $savedId = $this->item()->assertCreated()->json('data.id');

        // The failure comes after the item row and its default-locale translation are written.
        ArticleTranslation::creating(function (ArticleTranslation $translation): void {
            if ($translation->locale === 'it') {
                throw new RuntimeException('Translation write failed.');
            }
        });

        $this->item()->assertServerError();

        $this->assertSame([(int) $savedId], Article::query()->pluck('id')->all());
        $this->assertSame([(int) $savedId], ArticleTranslation::query()->distinct()->pluck('article_id')->all());
    }

    #[Test]
    public function seo_suggestions_refuse_the_generated_values(): void
    {
        $this->setSeoSuggestionSetting('1');
        $title = $this->fill()->assertOk()->json('data.values.title');

        $this->actingAs($this->adminUser, 'admin')->postJson(route('admin.api.seo_suggestion'), [
            'section' => 'articles',
            'locale' => 'en',
            'sources' => ['title' => $title],
        ])->assertUnprocessable()->assertJsonValidationErrors('sources');
    }

    #[Test]
    public function an_invalid_size_is_refused(): void
    {
        $this->fill(['size' => 'huge'])->assertUnprocessable()->assertJsonValidationErrors('size');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function fill(array $payload = []): TestResponse
    {
        return $this->actingAs($this->adminUser, 'admin')->postJson(route('admin.api.placeholder_content'), [
            'section' => 'articles',
            'size' => 'medium',
            'values' => [],
            ...$payload,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function item(array $payload = []): TestResponse
    {
        return $this->actingAs($this->adminUser, 'admin')->postJson(route('admin.api.placeholder_content.item'), [
            'section' => 'articles',
            'size' => 'small',
            ...$payload,
        ]);
    }

    private function editPage(): TestResponse
    {
        return $this->actingAs($this->adminUser, 'admin')->get(route('admin_create', ['section' => 'articles']))->assertOk();
    }

    private function listData(): TestResponse
    {
        return $this->actingAs($this->adminUser, 'admin')->getJson(route('admin_list_data', ['section' => 'articles']))->assertOk();
    }

    /**
     * @param  list<string>  $titles
     * @param  list<string>  $paragraphs
     */
    private function writePool(string $locale, array $titles, array $paragraphs): void
    {
        $this->app->make(PlaceholderContentPool::class)->write($locale, ['titles' => $titles, 'paragraphs' => $paragraphs]);
    }

    private function enablePaymentMethods(): void
    {
        Config::set('eraCms.admin.list.section.paymentmethods.placeholder_content', ['roles' => ['admin']]);
        Config::set('eraCms.admin.list.section.paymentmethods.roles', ['admin']);
    }

    private function adminWithRole(string $role): AdminUser
    {
        $user = AdminUser::factory()->create(['locale' => 'en']);
        $user->roles()->attach(Role::query()->firstOrCreate(['name' => $role], Role::factory()->make(['name' => $role, 'level' => 10])->getAttributes()));

        return $user;
    }
}
