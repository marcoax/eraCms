<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\AdminForm;
use App\eraCms\Admin\AdminFormLanguageSection;
use App\eraCms\Admin\Contracts\FieldRenderer;
use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Helpers\HasSeoFields;
use App\Models\Article;
use App\Models\Category;
use App\Models\Faq;
use App\Models\News;
use App\Models\Product;
use App\Models\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

/**
 * The translated fields of the admin form sit in the language selector, one
 * panel per locale, and every locale's field reaches the posted form.
 */
class AdminFormLanguageSectionTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    /** @return array<string, array{string|null, array<string, string>}> */
    public static function disabledSeoSettings(): array
    {
        return [
            'missing, one locale' => [null, ['en' => 'English']],
            'missing, multiple locales' => [null, ['en' => 'English', 'it' => 'Italiano']],
            'off, one locale' => ['0', ['en' => 'English']],
            'off, multiple locales' => ['0', ['en' => 'English', 'it' => 'Italiano']],
        ];
    }

    /** @param array<string, string> $locales */
    #[Test]
    #[DataProvider('disabledSeoSettings')]
    public function a_disabled_or_missing_seo_setting_hides_status_and_preview_but_keeps_manual_fields(?string $setting, array $locales): void
    {
        $this->setSeoSuggestionSetting($setting);
        config(['app.locales' => $locales]);

        $markup = new AdminForm()->getSeo(new Article)->toHtml();

        $this->assertStringNotContainsString('<seo-language-status-card', $markup);
        $this->assertStringNotContainsString('<seo-search-preview', $markup);
        foreach (array_keys($locales) as $locale) {
            $suffix = $locale === 'en' ? '' : '_'.$locale;
            foreach (['seo_title', 'seo_description', 'seo_no_index'] as $field) {
                $this->assertStringContainsString('name="'.$field.$suffix.'"', $markup);
            }
        }
    }

    #[Test]
    public function the_seo_form_shows_its_fields_in_a_language_selector_with_every_locale_in_the_markup(): void
    {
        $faq = $this->faqTranslatedIntoItalian();

        $seoMarkup = (new AdminForm)->getSeo($faq)->toHtml();

        $this->assertStringContainsString('<locale-tabs', $seoMarkup);
        $this->assertStringContainsString(':locales="{&quot;en&quot;:&quot;English&quot;,&quot;it&quot;:&quot;Italiano&quot;}"', $seoMarkup);
        $this->assertStringContainsString('heading="Search engines"', $seoMarkup);
        $this->assertLessThan(
            strpos($seoMarkup, '<tabs-content value="it"'),
            strpos($seoMarkup, '<tabs-content value="en"'),
        );
        foreach (['seo_title', 'seo_description', 'seo_no_index', 'seo_title_it', 'seo_description_it', 'seo_no_index_it'] as $name) {
            $this->assertStringContainsString('name="'.$name.'"', $seoMarkup);
        }
        $this->assertSame(1, substr_count($seoMarkup, 'name="seo_title"'));
        $this->assertStringContainsString('model-value="Seo italiano"', $seoMarkup);
        $this->assertStringNotContainsString('name="title_it"', $seoMarkup);
    }

    /**
     * @return array<string, array{class-string<Model&HasFieldSpec>}>
     */
    public static function modelsWithSeoFields(): array
    {
        return [
            'product' => [Product::class],
            'article' => [Article::class],
            'news' => [News::class],
            'category' => [Category::class],
        ];
    }

    /**
     * @param  class-string<Model&HasFieldSpec>  $modelClass
     */
    #[Test]
    #[DataProvider('modelsWithSeoFields')]
    public function every_model_with_seo_fields_posts_its_seo_fields_for_each_locale(string $modelClass): void
    {
        $model = $modelClass::factory()->create();

        $seoMarkup = (new AdminForm)->getSeo($model)->toHtml();

        $this->assertStringContainsString('<locale-tabs', $seoMarkup);
        foreach (['seo_title', 'seo_description', 'seo_title_it', 'seo_description_it'] as $name) {
            $this->assertStringContainsString('name="'.$name.'"', $seoMarkup);
        }
    }

    #[Test]
    public function the_language_tabs_carry_the_server_statuses_for_create_and_edit(): void
    {
        $this->setSeoSuggestionSetting('1');

        $faq = $this->faqTranslatedIntoItalian();
        $faq->translate('en')->forceFill(['seo_title' => 'English SEO', 'seo_description' => 'Description', 'seo_no_index' => true]);

        $markup = new AdminForm()->getSeo($faq)->toHtml();

        $this->assertMatchesRegularExpression('/<locale-tabs[^>]*:seo-statuses="/', $markup);
        $this->assertStringContainsString('&quot;status&quot;:&quot;hidden&quot;', $markup);
        $this->assertStringContainsString('&quot;status&quot;:&quot;incomplete&quot;', $markup);
        $this->assertStringContainsString('v-slot="{ locale, selectLocale }"', $markup);
        $this->assertStringNotContainsString('<seo-language-status-card', $markup);
        $this->assertStringNotContainsString(':seo-statuses=', new AdminForm()->get($faq)->toHtml());
        $this->assertStringContainsString(':seo-statuses=', new AdminForm()->getSeo(Faq::factory()->make())->toHtml());
    }

    #[Test]
    public function the_seo_fields_sit_beside_the_preview_inside_the_slot_that_binds_the_locale(): void
    {
        $markup = new AdminForm()->getSeo($this->faqTranslatedIntoItalian())->toHtml();
        $slot = strpos($markup, 'v-slot="{ locale, selectLocale }"');

        $this->assertStringContainsString('md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]', $markup);
        $this->assertNotFalse($slot);
        $this->assertLessThan(strpos($markup, '<seo-search-preview'), $slot);
        $this->assertLessThan(strpos($markup, '<seo-search-preview'), strpos($markup, '<seo-input-component'));
    }

    #[Test]
    public function a_single_locale_seo_form_still_shows_its_status_without_a_selector(): void
    {
        $this->setSeoSuggestionSetting('1');

        config(['app.locales' => ['en' => 'English']]);

        $markup = new AdminForm()->getSeo(Faq::factory()->make())->toHtml();

        $this->assertStringContainsString('<seo-language-status-card', $markup);
        $this->assertStringContainsString('locale="en"', $markup);
        $this->assertStringNotContainsString('<locale-tabs', $markup);
    }

    #[Test]
    public function status_locales_keep_the_default_first_and_secondary_configuration_order_and_escape_labels(): void
    {
        $this->setSeoSuggestionSetting('1');

        config(['app.locales' => ['fr' => 'French', 'en' => 'English', 'it' => '<script>Italian</script>']]);
        LaravelLocalization::setSupportedLocales(LaravelLocalization::getSupportedLocales() + ['fr' => ['name' => 'French', 'native' => 'Français']]);

        $markup = new AdminForm()->getSeo(Faq::factory()->make())->toHtml();
        preg_match('/:seo-statuses="([^"]+)"/', $markup, $matches);
        $locales = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['en', 'fr', 'it'], array_keys($locales));
        $this->assertSame('seo_title_it', $locales['it']['title']);
        $this->assertSame('<script>Italian</script>', $locales['it']['label']);
        $this->assertStringNotContainsString('<script>Italian</script>', $markup);
    }

    #[Test]
    public function a_nontranslated_seo_form_receives_the_statuses_with_shared_field_names(): void
    {
        $this->setSeoSuggestionSetting('1');

        $model = new class extends Model implements HasFieldSpec
        {
            use HasSeoFields;

            public function getFieldSpec(): array
            {
                return $this->getSeoAdminFields();
            }
        };
        $model->forceFill(['seo_title' => 'Title', 'seo_description' => 'Description', 'seo_no_index' => true]);

        $markup = new AdminForm()->getSeo($model)->toHtml();

        $this->assertStringContainsString('<locale-tabs', $markup);
        $this->assertSame(2, substr_count($markup, '&quot;status&quot;:&quot;hidden&quot;'));
        $this->assertSame(2, substr_count($markup, '&quot;noIndex&quot;:&quot;seo_no_index&quot;'));
    }

    #[Test]
    public function the_seo_counters_warn_at_the_lengths_the_public_site_truncates_to(): void
    {
        config([
            'seotools.lara_setting.title' => 58,
            'seotools.lara_setting.description' => 150,
        ]);

        $seoMarkup = (new AdminForm)->getSeo(Faq::factory()->create())->toHtml();

        $this->assertStringContainsString(':max-chars="58"', $seoMarkup);
        $this->assertStringContainsString(':max-chars="150"', $seoMarkup);
    }

    #[Test]
    public function the_no_index_switch_posts_zero_while_off_and_one_while_on(): void
    {
        $faq = $this->faqTranslatedIntoItalian();
        $faq->translateOrNew('it')->seo_no_index = 1;
        $faq->save();

        $seoMarkup = (new AdminForm)->getSeo($faq->fresh())->toHtml();

        $this->assertStringContainsString('<input type="hidden" name="seo_no_index_it" value="0" />', $seoMarkup);
        $this->assertMatchesRegularExpression('/role="switch" name="seo_no_index_it" value="1" class="form-switch" checked/', $seoMarkup);
        $this->assertMatchesRegularExpression('/role="switch" name="seo_no_index" value="1" class="form-switch"\s*\/>/', $seoMarkup);
    }

    #[Test]
    public function the_ordinary_form_puts_its_translated_fields_in_the_selector_where_the_first_one_was(): void
    {
        $faq = $this->faqTranslatedIntoItalian();

        $markup = (new AdminForm)->get($faq)->toHtml();

        $this->assertStringContainsString('<locale-tabs', $markup);
        $this->assertStringContainsString('heading=""', $markup);
        $this->assertSame(1, substr_count($markup, 'name="title"'));
        $this->assertStringContainsString('name="title_it"', $markup);
        $this->assertStringContainsString('Titolo italiano', $markup);
        $this->assertStringNotContainsString('name="seo_title', $markup);
        $panels = strpos($markup, '<tabs-content value="en"');
        $this->assertLessThan($panels, strpos($markup, 'name="id"'));
        $this->assertGreaterThan($panels, strpos($markup, 'name="sort"'));
    }

    #[Test]
    public function the_seo_title_hands_its_escaped_value_and_limit_to_the_shared_counter_component(): void
    {
        $faq = $this->faqTranslatedIntoItalian();
        $faq->translateOrNew('it')->seo_title = 'Seo "italiano"';
        $faq->save();

        $seoMarkup = (new AdminForm)->getSeo($faq->fresh())->toHtml();

        $this->assertStringContainsString('<seo-input-component', $seoMarkup);
        $this->assertStringContainsString('model-value="Seo &quot;italiano&quot;"', $seoMarkup);
        $this->assertStringContainsString(':max-chars="65"', $seoMarkup);
    }

    #[Test]
    public function a_model_without_translations_renders_no_language_selector(): void
    {
        $markup = (new AdminForm)->get(Role::factory()->create(['name' => 'editor', 'level' => 1]))->toHtml();

        $this->assertStringNotContainsString('<locale-tabs', $markup);
    }

    #[Test]
    public function a_row_split_by_the_selector_gives_each_of_its_fields_a_row_of_its_own(): void
    {
        $fieldSpec = [
            'code' => ['row-item' => 'start'],
            'title' => ['row-item' => 'stop'],
            'name' => ['row-item' => 'start'],
            'subtitle' => ['row-item' => 'stop'],
        ];

        $rows = (new AdminFormLanguageSection($this->recordingRenderer()))->withoutSplitRows($fieldSpec, ['title', 'name', 'subtitle']);

        $this->assertSame(['code' => [], 'title' => [], 'name' => ['row-item' => 'start'], 'subtitle' => ['row-item' => 'stop']], $rows);
    }

    #[Test]
    public function a_translated_attribute_missing_from_the_field_spec_is_skipped(): void
    {
        $model = new class extends Model implements HasFieldSpec
        {
            /** @var array<int, string> */
            public array $translatedAttributes = ['ghost'];

            /**
             * @return array<string, array<string, mixed>>
             */
            public function getFieldSpec(): array
            {
                return [];
            }

            public function translate(?string $locale = null): ?Model
            {
                return null;
            }
        };

        $this->assertSame([], (new AdminFormLanguageSection($this->recordingRenderer()))->selectorFields($model, false));
    }

    #[Test]
    public function only_the_fields_of_the_group_on_screen_reach_the_renderer(): void
    {
        $model = new class extends Model implements HasFieldSpec
        {
            /** @var array<int, string> */
            public array $translatedAttributes = ['title', 'seo_title'];

            /**
             * @return array<string, array<string, mixed>>
             */
            public function getFieldSpec(): array
            {
                return ['title' => ['type' => 'string'], 'seo_title' => ['type' => 'string']];
            }

            public function translate(?string $locale = null): ?Model
            {
                return null;
            }
        };

        $renderer = $this->recordingRenderer();

        (new AdminFormLanguageSection($renderer))->selectorPanels($model, false);

        $this->assertSame(['title', 'title_it'], $renderer->renderedKeys);
    }

    #[Test]
    public function a_secondary_locale_field_keeps_its_empty_value_on_edit_and_proposes_its_default_on_create(): void
    {
        $edited = $this->modelWithDefaultTitle()->forceFill(['id' => 7]);
        $created = $this->modelWithDefaultTitle();

        $editMarkup = (new AdminForm)->get($edited)->toHtml();
        $createMarkup = (new AdminForm)->get($created)->toHtml();

        $this->assertMatchesRegularExpression('/name="title_it"[^>]*value=""/', $editMarkup);
        $this->assertStringNotContainsString('Proposed title', $editMarkup);
        $this->assertMatchesRegularExpression('/name="title_it"[^>]*value="Proposed title"/', $createMarkup);
    }

    private function modelWithDefaultTitle(): Model&HasFieldSpec
    {
        return new class extends Model implements HasFieldSpec
        {
            /** @var array<int, string> */
            public array $translatedAttributes = ['title'];

            /**
             * @return array<string, array<string, mixed>>
             */
            public function getFieldSpec(): array
            {
                return ['title' => ['type' => 'string', 'display' => 1, 'label' => 'Title', 'default_value' => 'Proposed title']];
            }

            public function translate(?string $locale = null): ?Model
            {
                return (new class extends Model {})->forceFill(['title' => null]);
            }
        };
    }

    /**
     * A field renderer that records what the language selector asked it to render,
     * so a test can assert the selection without building a whole admin form.
     */
    private function recordingRenderer(): FieldRenderer
    {
        return new class implements FieldRenderer
        {
            /** @var array<int, string> */
            public array $renderedKeys = [];

            public function renderField(array $property, string $key, mixed $value = '', string $locale = ''): string
            {
                $this->renderedKeys[] = $key;

                return '';
            }
        };
    }

    private function faqTranslatedIntoItalian(): Faq
    {
        $faq = Faq::factory()->create(['title' => 'English title']);
        $faq->translateOrNew('it')->title = 'Titolo italiano';
        $faq->translateOrNew('it')->seo_title = 'Seo italiano';
        $faq->save();

        return $faq->fresh();
    }
}
