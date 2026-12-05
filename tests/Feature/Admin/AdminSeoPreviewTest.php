<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\AdminForm;
use App\eraCms\Admin\AdminSeoPreview;
use App\eraCms\Admin\Decorators\AdminForm\SelectBaseComponent;
use App\Models\Article;
use App\Models\Category;
use App\Models\Example;
use App\Models\Faq;
use App\Models\Location;
use App\Models\News;
use App\Models\Product;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

class AdminSeoPreviewTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    /** @return array<string, array{class-string<Model>, bool}> */
    public static function contents(): array
    {
        return ['new article' => [Article::class, false], 'saved article' => [Article::class, true],
            'new news' => [News::class, false], 'saved news' => [News::class, true],
            'new product' => [Product::class, false], 'saved product' => [Product::class, true],
            'new category' => [Category::class, false], 'saved category' => [Category::class, true],
            'new example' => [Example::class, false], 'saved example' => [Example::class, true],
            'new faq' => [Faq::class, false], 'saved faq' => [Faq::class, true],
            'new location' => [Location::class, false], 'saved location' => [Location::class, true],
            'new project' => [Project::class, false], 'saved project' => [Project::class, true]];
    }

    #[Test]
    #[DataProvider('contents')]
    public function preview_supports_create_and_edit_without_writes_or_an_ai_provider(string $class, bool $saved): void
    {
        $this->setSeoSuggestionSetting('1');

        config(['app.locales' => ['en' => 'English', 'it' => 'Italiano']]);
        $model = $saved ? $class::factory()->create($class === Product::class ? ['category_id' => Category::factory()->create()->id] : []) : new $class;
        $before = $saved ? $model->fresh()->translations->map->getRawOriginal()->all() : [];
        $inMemoryBefore = $model->getTranslationsArray();
        DB::enableQueryLog();
        DB::flushQueryLog();

        $html = (string) new AdminForm()->getSeo($model);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame($inMemoryBefore, $model->getTranslationsArray());
        $this->assertStringContainsString('<seo-search-preview', $html);
        $this->assertStringContainsString(':locale="locale"', $html);
        $this->assertStringNotContainsString('<seo-suggestion-panel', $html);
        $this->assertLessThan(strpos($html, '<seo-search-preview'), strpos($html, '<seo-input-component'));
        foreach ($queries as $query) {
            $this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|replace)\b/i', $query['query']);
        }
        if ($saved) {
            $this->assertSame($before, $model->fresh()->translations->map->getRawOriginal()->all());
        }
    }

    #[Test]
    public function props_use_the_existing_translated_field_names_site_name_and_independent_presentation_limits(): void
    {
        config(['app.locale' => 'en', 'app.locales' => ['en' => 'English', 'it' => 'Italiano'],
            'eraCms.website.option.app.name' => 'Ceramics', 'eraCms.admin.option.seo_preview' => ['title' => 42, 'description' => 95],
            'seotools.lara_setting.title' => 65]);
        $article = Article::factory()->create(['title' => 'Bowls', 'slug' => 'bowls']);
        $article->translateOrNew('it')->forceFill(['title' => 'Ciotole', 'slug' => 'ciotole']);
        $article->save();

        $props = AdminSeoPreview::forModel($article->fresh());

        $this->assertSame('Ceramics', $props['siteName']);
        $this->assertSame(['title' => 42, 'description' => 95], $props['limits']);
        $this->assertSame(['name' => 'title', 'value' => 'Bowls'], $props['locales']['en']['fields']['title']);
        $this->assertSame(['name' => 'title_it', 'value' => 'Ciotole'], $props['locales']['it']['fields']['title']);
        $this->assertStringEndsWith('/ciotole', $props['locales']['it']['url']);
        $this->assertSame(['seo_title', 'title'], $props['textFields']['title']);
        $this->assertStringEndsWith('/__eracms_preview_slug__', $props['locales']['it']['urlTemplate']);
        $this->assertStringNotContainsString('/home', $props['locales']['it']['homeUrl']);
        $this->assertSame('ciotole', $article->translate('it')->slug);
        $this->assertSame('ciotole', $article->fresh()->translate('it')->slug);
        $this->assertSame(65, $article->getSeoAdminFields()['seo_title']['max']);
    }

    #[Test]
    public function product_uses_saved_permalinks_or_existing_route_patterns_without_saving_missing_ones(): void
    {
        $product = Product::factory()->create(['category_id' => Category::factory()->create()->id, 'slug' => 'bowl']);
        $product->translateOrNew('it')->forceFill(['slug' => 'ciotola', 'permalink' => 'catalogo/ciotola']);
        $product->save();
        $product = $product->fresh();
        DB::enableQueryLog();
        DB::flushQueryLog();

        $props = AdminSeoPreview::forModel($product);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertStringEndsWith('/catalogo/ciotola', $props['locales']['it']['url']);
        $this->assertStringContainsString('__eracms_preview_slug__', $props['locales']['it']['urlTemplate']);
        $this->assertSame('permalink_it', $props['locales']['it']['permalink']['name']);
        $this->assertSame('catalogo/ciotola', $props['locales']['it']['permalink']['value']);
        $this->assertStringEndsWith('/__eracms_preview_slug__', $props['locales']['it']['permalink']['urlTemplate']);
        $this->assertSame('catalogo/ciotola', $product->translate('it')->permalink);
        $this->assertStringContainsString('__eracms_preview_slug__', $props['locales']['en']['urlTemplate']);
        $this->assertSame('bowl', $product->translate('en')->slug);
        $this->assertSame('bowl', $product->fresh()->translate('en')->slug);
        $this->assertStringContainsString('bowl', $props['locales']['en']['url']);
        $this->assertNull($product->fresh()->translate('en')->permalink);
        foreach ($queries as $query) {
            $this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|replace)\b/i', $query['query']);
        }
    }

    /** @return array<string, array{class-string<Model>, bool}> */
    public static function relationContents(): array
    {
        return ['new product' => [Product::class, false], 'saved product' => [Product::class, true],
            'new article' => [Article::class, false], 'saved article' => [Article::class, true]];
    }

    #[Test]
    #[DataProvider('relationContents')]
    public function relation_choices_supply_localized_route_templates_without_queries_or_mutation(string $class, bool $saved): void
    {
        $relatedClass = $class === Product::class ? Category::class : Article::class;
        $field = $class === Product::class ? 'category_id' : 'parent_id';
        $choices = collect(['bowls', 'plates'])->map(function (string $slug) use ($relatedClass): Model {
            $choice = $relatedClass::factory()->create(['slug' => $slug]);
            $choice->translateOrNew('it')->forceFill(['slug' => 'it-'.$slug]);
            $choice->save();

            return $choice->fresh();
        });
        $model = $saved ? $class::factory()->create([$field => $choices[0]->id]) : new $class;
        $before = $model->getTranslationsArray();
        $property = ['label' => 'Choice', 'foreign_key' => 'id', 'label_key' => 'title', 'seo_preview' => true];
        DB::enableQueryLog();
        DB::flushQueryLog();

        $html = new SelectBaseComponent($property, $model)->get($choices, $field);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        preg_match('/data-seo-preview-choices="([^"]+)"/', $html, $match);
        $templates = json_decode(html_entity_decode($match[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(2, $templates['slugs']);
        foreach ($choices as $index => $choice) {
            $urls = $templates['templates'];
            $slug = ['bowls', 'plates'][$index];
            $englishPrefix = $class === Product::class ? 'products/' : '';
            $italianPrefix = $class === Product::class ? 'prodotti/' : '';
            $this->assertSame($slug, $templates['slugs'][$choice->id]['en']);
            $this->assertStringEndsWith('/'.$englishPrefix.'__eracms_preview_relation__/__eracms_preview_slug__', $urls['en']['urlTemplate']);
            $this->assertSame('it-'.$slug, $templates['slugs'][$choice->id]['it']);
            $this->assertStringEndsWith('/'.$italianPrefix.'__eracms_preview_relation__/__eracms_preview_slug__', $urls['it']['urlTemplate']);
        }
        $this->assertSame([], $queries, 'Already loaded select choices must not introduce per-option queries.');
        $this->assertSame($before, $model->getTranslationsArray());
        $this->assertSame('bowls', $choices[0]->translate('en')->slug);
        $this->assertSame('it-bowls', $choices[0]->fresh()->translate('it')->slug);
    }

    #[Test]
    public function relation_url_generation_does_not_grow_with_the_number_of_choices(): void
    {
        config(['app.locales' => ['en' => 'English', 'it' => 'Italiano']]);
        $choices = Category::factory()->count(3)->create();
        $product = new Product;
        // Warm the localization package's translated-route cache before comparing URL work.
        AdminSeoPreview::forRelationChoices($product, 'category_id', $choices, 'id');
        $generator = URL::getFacadeRoot();
        $calls = 0;
        URL::partialMock()->shouldReceive('to')->andReturnUsing(function (...$arguments) use ($generator, &$calls): string {
            $calls++;

            return $generator->to(...$arguments);
        });
        $counts = [];

        foreach ([$choices->take(1), $choices] as $options) {
            $calls = 0;
            $html = new SelectBaseComponent(['label' => 'Category', 'seo_preview' => true], $product)->get($options, 'category_id');
            $counts[] = $calls;

            $this->assertStringContainsString('data-seo-preview-choices', $html);
        }
        $this->assertGreaterThan(0, $counts[0]);
        $this->assertSame($counts[0], $counts[1], 'URL generation must stay constant as choices grow.');
    }

    #[Test]
    public function relation_preview_data_is_only_emitted_for_full_forms_with_a_preview_and_url_dependent_relations(): void
    {
        Category::factory()->create();
        $product = new Product;

        $this->assertStringContainsString('data-seo-preview-choices', (string) new AdminForm()->get($product, seoPreview: true));
        $this->assertStringNotContainsString('data-seo-preview-choices', (string) new AdminForm()->get($product));
        $this->assertStringNotContainsString('data-seo-preview-choices', (string) new AdminForm()->context('media')->get($product, seoPreview: true));
        $this->assertNull(AdminSeoPreview::forRelationChoices(new Category, 'parent_id', [], 'id'));
        $this->assertNull(AdminSeoPreview::forRelationChoices(new Location, 'parent_id', [], 'id'));
        $article = new Article;
        $article->sluggable['slug']['translatable'] = false;
        $this->assertNull(AdminSeoPreview::forRelationChoices($article, 'parent_id', [], 'id'));
    }

    #[Test]
    public function home_parent_uses_the_existing_italian_slug_rule_for_every_locale_without_mutation(): void
    {
        $parent = Article::factory()->create(['slug' => 'english-home']);
        $parent->translateOrNew('it')->forceFill(['slug' => 'home']);
        $parent->save();
        $before = $parent->getTranslationsArray();

        $data = AdminSeoPreview::forRelationChoices(new Article, 'parent_id', [$parent], 'id');

        $this->assertSame(['en' => null, 'it' => null], $data['slugs'][$parent->id]);
        $this->assertStringEndsWith('/__eracms_preview_slug__', $data['empty']['en']['urlTemplate']);
        $this->assertSame($before, $parent->getTranslationsArray());
        $this->assertSame($before, $parent->fresh()->getTranslationsArray());
    }

    #[Test]
    public function preview_query_count_does_not_grow_per_locale(): void
    {
        $product = Product::factory()->create(['category_id' => Category::factory()->create()->id]);
        $counts = [];
        foreach ([['en' => 'English'], ['en' => 'English', 'it' => 'Italiano']] as $locales) {
            config(['app.locale' => 'en', 'app.locales' => $locales]);
            $record = $product->fresh();
            DB::enableQueryLog();
            DB::flushQueryLog();

            AdminSeoPreview::forModel($record);
            $counts[] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }

        $this->assertSame([2, 2], $counts, 'Reading a second locale should reuse the loaded category and translations.');
    }

    #[Test]
    public function rendered_payload_escapes_authored_text_without_changing_its_value(): void
    {
        $this->setSeoSuggestionSetting('1');

        $text = '\"><img src=x onerror=alert(1)> & \'quote\'';
        config(['eraCms.website.option.app.name' => $text]);
        $model = Article::factory()->make(['seo_title' => $text]);

        $html = (string) new AdminForm()->getSeo($model);

        $this->assertStringNotContainsString('<img src=x', $html);
        preg_match('/<seo-search-preview\\s+:preview="([^"]+)"/', $html, $match);
        $props = json_decode(html_entity_decode($match[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($text, $props['siteName']);
        $this->assertSame($text, $props['locales']['en']['fields']['seo_title']['value']);
    }

    #[Test]
    public function single_locale_binds_the_preview_directly_and_non_seo_forms_do_not_render_it(): void
    {
        $this->setSeoSuggestionSetting('1');

        config(['app.locale' => 'en', 'app.locales' => ['en' => 'English']]);
        $article = new Article;

        $this->assertStringContainsString('locale="en"', (string) new AdminForm()->getSeo($article));
        $this->assertStringNotContainsString('<seo-search-preview', (string) new AdminForm()->get($article));
        $this->assertStringNotContainsString('<seo-search-preview', (string) new AdminForm()->context('media')->getSeo($article));
    }

    #[Test]
    public function example_and_faq_urls_follow_the_existing_admin_preview_rules(): void
    {
        foreach ([Example::factory()->create(), Faq::factory()->create()] as $model) {
            $props = AdminSeoPreview::forModel($model);

            $this->assertSame(ma_get_admin_preview_url($model, 'en'), $props['locales']['en']['url']);
            $this->assertNotSame('', $props['locales']['en']['url']);
        }
    }

    #[Test]
    public function missing_saved_article_translation_never_localizes_the_admin_request(): void
    {
        $this->app->instance('request', Request::create('https://eracms.test/admin/edit/articles/1'));
        $article = Article::factory()->create(['slug' => 'bowls']);
        $article->translateOrNew('it')->forceFill(['slug' => null]);
        $article->save();

        $props = AdminSeoPreview::forModel($article->fresh());

        $this->assertStringNotContainsString('/admin/', $props['locales']['it']['url']);
        $this->assertSame('bowls', $article->fresh()->translate('en')->slug);
    }

    #[Test]
    public function create_preserves_the_article_rule_that_ignores_slug_translation(): void
    {
        $article = Article::factory()->make(['slug' => 'shared-page']);
        $article->translateOrNew('it')->forceFill(['slug' => 'ignored-slug']);
        $article->sluggable['slug']['translatable'] = false;

        $props = AdminSeoPreview::forModel($article);

        $this->assertStringEndsWith('/shared-page', $props['locales']['it']['url']);
        $this->assertStringNotContainsString('ignored-slug', $props['locales']['it']['urlTemplate']);
        $this->assertSame('ignored-slug', $article->translate('it')->slug);
    }

    #[Test]
    public function unsaved_article_urls_never_point_to_the_current_admin_request(): void
    {
        $this->app->instance('request', Request::create('https://eracms.test/admin/create/articles'));

        $props = AdminSeoPreview::forModel(new Article);

        foreach ($props['locales'] as $locale) {
            $this->assertStringNotContainsString('/admin/', $locale['url']);
        }
    }
}
