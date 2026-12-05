<?php

namespace Tests\Feature\Console;

use App\Models\Article;
use App\Models\Category;
use App\Models\News;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SeoCommandsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locales' => ['it' => 'Italiano', 'en' => 'English'], 'app.locale' => 'it',
            'eraCms.admin.seo_suggestion.driver' => 'ai', 'ai.providers.opencode.key' => null]);
    }

    #[Test]
    public function pages_lists_all_configured_sections_with_tree_order_limits_and_explicit_locales_without_ai(): void
    {
        $parent = $this->content('articles', ['sort' => 2]);
        $child = $this->content('articles', ['parent_id' => $parent->id, 'sort' => 1]);
        $news = $this->content('news');
        $product = $this->content('products');

        foreach (['it', 'en'] as $locale) {
            $output = $this->command('seo:pages', ['--locale' => $locale]);
            $this->assertSame(['title' => 65, 'description' => 160], $output['limits']);
            $this->assertSame(['articles:'.$child->id, 'articles:'.$parent->id, 'news:'.$news->id, 'products:'.$product->id], array_column($output['items'], 'id'));
            $this->assertSame('articles:'.$parent->id, $output['items'][0]['parentId']);
            foreach ($output['items'] as $item) {
                $this->assertSame('Title '.$locale, $item['title']);
                $this->assertSame('SEO '.$locale, $item['seo']['title']);
                $this->assertSame('Description '.$locale, $item['seo']['description']);
                $this->assertFalse($item['seo']['noindex']);
                $this->assertNotEmpty($item['group']);
                $this->assertStringContainsString('slug-'.$locale, $item['url']);
            }
        }
    }

    /** @return array<string, array{string, string}> */
    public static function sectionsAndLocales(): array
    {
        return [
            'article it' => ['articles', 'it'], 'article en' => ['articles', 'en'],
            'news it' => ['news', 'it'], 'news en' => ['news', 'en'],
            'product it' => ['products', 'it'], 'product en' => ['products', 'en'],
        ];
    }

    #[Test]
    #[DataProvider('sectionsAndLocales')]
    public function page_returns_configured_plain_text_sources_and_per_locale_seo(string $section, string $locale): void
    {
        $record = $this->content($section);
        config(['eraCms.admin.list.section.'.$section.'.seo_suggestion' => ['fields' => ['description']]]);

        $output = $this->command('seo:page', ['--id' => $section.':'.$record->id, '--locale' => $locale]);

        $this->assertSame($section.':'.$record->id, $output['id']);
        $this->assertSame($locale, $output['locale']);
        $this->assertSame(['description' => 'Text '.$locale.' bold & next'], $output['sources']);
        $this->assertSame(['title' => 'SEO '.$locale, 'description' => 'Description '.$locale, 'noindex' => false], $output['seo']);
    }

    #[Test]
    #[DataProvider('sectionsAndLocales')]
    public function apply_changes_only_supplied_seo_fields_of_the_requested_translation(string $section, string $locale): void
    {
        $record = $this->content($section);
        $before = $this->translations($record);
        $title = str_repeat('Long ', 30).'quotes " \' ; $(literal)';

        $output = $this->command('seo:apply', ['--id' => $section.':'.$record->id, '--locale' => $locale, '--title' => $title]);

        $this->assertTrue($output['ok']);
        $this->assertSame(['title' => $title, 'description' => 'Description '.$locale, 'noindex' => false], $output['seo']);
        $before[$locale]['seo_title'] = $title;
        $this->assertSame($before, $this->translations($record));
    }

    #[Test]
    public function apply_accepts_an_explicit_empty_value_and_long_description_without_changing_exclusion(): void
    {
        $record = $this->content('products');
        $record->translate('en')->seo_no_index = true;
        $record->save();
        $description = str_repeat('word ', 40);

        $output = $this->command('seo:apply', ['--id' => 'products:'.$record->id, '--locale' => 'en', '--title' => '', '--description' => $description]);

        $this->assertSame(['ok' => true, 'seo' => ['title' => '', 'description' => $description, 'noindex' => true]], $output);
        $this->assertSame('', $record->fresh()->translate('en')->seo_title);
        $this->assertSame($description, $record->fresh()->translate('en')->seo_description);
    }

    #[Test]
    public function reads_never_write_or_create_translations_or_missing_product_permalinks(): void
    {
        $product = $this->content('products');
        $product->translations()->where('locale', 'it')->delete();
        config(['translatable.use_fallback' => true, 'translatable.use_property_fallback' => true]);
        DB::enableQueryLog();
        DB::flushQueryLog();

        $page = $this->command('seo:page', ['--id' => 'products:'.$product->id, '--locale' => 'it']);
        $this->command('seo:pages', ['--locale' => 'en']);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame(['title' => '', 'description' => '', 'noindex' => false], $page['seo']);
        $this->assertSame([], $page['sources']);
        foreach ($queries as $query) {
            $this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|replace)\b/i', $query['query']);
        }
        $this->assertSame(1, $product->fresh()->translations->count());
        $this->assertNull($product->fresh()->translate('en')->permalink);
    }

    #[Test]
    public function saved_product_permalink_wins_over_slug_without_persisting_changes(): void
    {
        $record = $this->content('products');
        $record->translate('en')->permalink = 'custom-product';
        $record->save();

        $output = $this->command('seo:page', ['--id' => 'products:'.$record->id, '--locale' => 'en']);

        $this->assertStringEndsWith('/custom-product', $output['url']);
    }

    #[Test]
    public function json_preserves_console_markup_and_uses_the_configured_limits_and_sections(): void
    {
        $record = $this->content('news');
        config(['eraCms.admin.list.section.articles.seo_suggestion' => null,
            'eraCms.admin.list.section.products.seo_suggestion' => null,
            'eraCms.admin.list.section.news.seo_suggestion' => ['fields' => ['description']],
            'seotools.lara_setting.title' => 70, 'seotools.lara_setting.description' => 180]);
        $title = '<info>Literal</info> & "quotes"';
        $this->command('seo:apply', ['--locale' => 'en', '--id' => 'news:'.$record->id, '--title' => $title]);

        $output = $this->command('seo:pages', ['--locale' => 'en']);

        $this->assertSame(['title' => 70, 'description' => 180], $output['limits']);
        $this->assertCount(1, $output['items']);
        $this->assertSame($title, $output['items'][0]['seo']['title']);
    }

    #[Test]
    public function product_list_query_count_does_not_grow_per_record(): void
    {
        config(['eraCms.admin.seo_suggestion.sections' => ['products' => ['description']]]);
        $this->content('products');
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->command('seo:pages', ['--locale' => 'en']);
        $one = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->content('products');
        $this->content('products');
        DB::enableQueryLog();
        DB::flushQueryLog();

        $output = $this->command('seo:pages', ['--locale' => 'en']);
        $three = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertCount(3, $output['items']);
        $this->assertSame($one, $three, "List queries: one product=$one, three products=$three");
    }

    /** @return array<string, array{string, array<string, string>}> */
    public static function invalidInput(): array
    {
        return [
            'missing locale' => ['seo:pages', []],
            'unknown locale' => ['seo:pages', ['--locale' => 'xx']],
            'missing id' => ['seo:page', ['--locale' => 'en']],
            'malformed id' => ['seo:page', ['--locale' => 'en', '--id' => 'articles:1:2']],
            'unknown section' => ['seo:page', ['--locale' => 'en', '--id' => 'unknown:1']],
            'disabled section' => ['seo:apply', ['--locale' => 'en', '--id' => 'users:1', '--title' => 'No']],
            'missing record' => ['seo:apply', ['--locale' => 'en', '--id' => 'articles:999999', '--title' => 'No']],
        ];
    }

    #[Test]
    #[DataProvider('invalidInput')]
    public function invalid_input_returns_a_protocol_error_and_nonzero_exit(string $command, array $options): void
    {
        $output = $this->command($command, $options, 1);

        $this->assertSame(['ok', 'message'], array_keys($output));
        $this->assertFalse($output['ok']);
        $this->assertNotEmpty($output['message']);
        $this->assertStringNotContainsString('seo.', $output['message']);
    }

    #[Test]
    public function apply_without_values_fails_without_modifying_content(): void
    {
        $record = $this->content('articles');
        $before = $this->translations($record);

        $output = $this->command('seo:apply', ['--locale' => 'en', '--id' => 'articles:'.$record->id], 1);

        $this->assertFalse($output['ok']);
        $this->assertSame($before, $this->translations($record));
    }

    #[Test]
    #[DataProvider('sectionsAndLocales')]
    public function apply_rejects_a_missing_translation_without_creating_it_or_using_fallback(string $section, string $locale): void
    {
        $record = $this->content($section);
        $record->translations()->where('locale', $locale)->delete();
        config(['translatable.use_fallback' => true, 'translatable.use_property_fallback' => true]);
        $before = $this->translations($record);
        DB::enableQueryLog();
        DB::flushQueryLog();

        $output = $this->command('seo:apply', ['--locale' => $locale, '--id' => $section.':'.$record->id, '--title' => 'New SEO title'], 1);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $messages = [
            'it' => "La traduzione it non esiste. Creala nell'admin prima di aggiornare il SEO.",
            'en' => 'The en translation does not exist. Create it in the admin before updating its SEO.',
        ];
        $this->assertSame(['ok' => false, 'message' => $messages[$locale]], $output);
        $this->assertSame($before, $this->translations($record));
        foreach ($queries as $query) {
            $this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|replace)\b/i', $query['query']);
        }
    }

    /** Persisted translation fields, excluding the normal edit timestamp. */
    private function translations(Model $record): array
    {
        return $record->fresh()->translations->mapWithKeys(function (Model $translation): array {
            $attributes = $translation->getRawOriginal();
            unset($attributes['updated_at']);

            return [$translation->locale => $attributes];
        })->all();
    }

    /** @param array<string, mixed> $attributes */
    private function content(string $section, array $attributes = []): Model
    {
        $class = ['articles' => Article::class, 'news' => News::class, 'products' => Product::class][$section];
        if ($section === 'products') {
            $attributes['category_id'] = Category::factory()->create()->id;
        }
        $record = $class::factory()->create($attributes);
        foreach (['it', 'en'] as $locale) {
            $values = ['title' => 'Title '.$locale, 'slug' => 'slug-'.$locale,
                'description' => '<p>Text '.$locale.' <strong>bold</strong> &amp;</p><p>next</p>',
                'seo_title' => 'SEO '.$locale, 'seo_description' => 'Description '.$locale];
            if ($section === 'news') {
                $values += ['created_by' => 1, 'update_by' => 1];
            }
            $record->translateOrNew($locale)->forceFill($values);
        }
        $record->save();

        return $record->fresh();
    }

    /** @param array<string, string> $options
     * @return array<string, mixed>
     */
    private function command(string $command, array $options, int $exit = 0): array
    {
        $previousLocale = app()->getLocale();
        $this->assertSame($exit, Artisan::call($command, $options + ['--json' => true]));
        $this->assertSame($previousLocale, app()->getLocale());

        return json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    }
}
