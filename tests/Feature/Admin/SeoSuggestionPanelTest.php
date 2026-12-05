<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\AdminForm;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Domain\Admin\AdminSectionViewModel;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Faq;
use App\Models\News;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

/**
 * The SEO section of the full form carries the SEO Suggestion panel of the
 * sections configured for it, and tells which locales hold Placeholder Content.
 */
class SeoSuggestionPanelTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSeoSuggestionSetting('1');
        Config::set('eraCms.admin.list.section.news.seo_suggestion.roles', null);
    }

    #[Test]
    public function the_edit_form_flags_only_the_locale_whose_saved_sources_hold_placeholder_content(): void
    {
        $article = Article::factory()->create(['title' => 'Handmade bowls']);
        $article->translateOrNew('it')->title = 'Ciotole';
        $article->translateOrNew('it')->description = '<p>LOREM&nbsp;<em>ipsum</em> dolor</p>';
        $article->save();

        $panel = $this->editPanel('articles', $article->fresh());

        $this->assertSame(['it'], $panel['placeholderLocales']);
    }

    #[Test]
    public function placeholder_content_outside_the_configured_sources_is_not_flagged(): void
    {
        $article = Article::factory()->create(['title' => 'Handmade bowls', 'menu_title' => 'Lorem ipsum']);

        $this->assertSame([], $this->editPanel('articles', $article->fresh())['placeholderLocales']);
    }

    #[Test]
    public function the_create_form_flags_no_locale(): void
    {
        $article = new Article;
        $article->title = 'Lorem ipsum';

        $this->assertSame([], $this->editPanel('articles', $article)['placeholderLocales']);
    }

    #[Test]
    public function the_panel_names_the_form_fields_of_each_locale_and_the_configured_lengths(): void
    {
        Config::set('seotools.lara_setting.title', 50);

        $panel = $this->editPanel('news', new News);

        $this->assertSame('news', $panel['section']);
        $this->assertNull($panel['recordId']);
        $this->assertSame(50, $panel['titleMaxLength']);
        $this->assertSame((int) config('seotools.lara_setting.description'), $panel['descriptionMaxLength']);
        $this->assertSame(
            ['sources' => ['title' => 'title', 'subtitle' => 'subtitle', 'description' => 'description'], 'seoTitle' => 'seo_title', 'seoDescription' => 'seo_description'],
            $panel['fields']['en'],
        );
        $this->assertSame(
            ['sources' => ['title' => 'title_it', 'subtitle' => 'subtitle_it', 'description' => 'description_it'], 'seoTitle' => 'seo_title_it', 'seoDescription' => 'seo_description_it'],
            $panel['fields']['it'],
        );
    }

    /** @return array<string, array{string|null}> */
    public static function disabledSettings(): array
    {
        return ['switched off' => ['0'], 'missing row' => [null]];
    }

    #[Test]
    #[DataProvider('disabledSettings')]
    public function a_section_not_configured_or_a_disabled_feature_gets_no_panel(?string $setting): void
    {
        $this->assertNull($this->viewModel('faqs', new Faq)->data['seoSuggestion']);

        $this->setSeoSuggestionSetting($setting);

        $this->assertNull($this->viewModel('news', new News)->data['seoSuggestion']);
    }

    #[Test]
    public function the_edit_page_binds_the_panel_to_the_locale_selected_in_the_seo_section(): void
    {
        $news = News::factory()->create();

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin_edit', ['section' => 'news', 'id' => $news->id]))
            ->assertOk()
            ->assertSee('<template v-slot="{ locale, selectLocale }">', false)
            ->assertSee('<template v-slot:actions="{ locale, selectLocale }"><seo-suggestion-panel', false)
            ->assertSee(':locale="locale"', false);
    }

    #[Test]
    public function the_placeholder_notice_follows_the_selected_locale_with_the_flagged_locales(): void
    {
        $news = News::factory()->create();

        $markup = new AdminForm()->getSeo($news, ['placeholderLocales' => ['it']] + $this->editPanel('news', $news))->toHtml();

        $this->assertMatchesRegularExpression('/<seo-placeholder-notice\s+:locale="locale"\s+:placeholder-locales="\[&quot;it&quot;\]"/', $markup);
    }

    #[Test]
    public function the_edit_page_of_a_section_without_suggestions_has_no_panel(): void
    {
        Config::set('eraCms.admin.list.section.faqs.showSeo', 1);
        $faq = Faq::factory()->create();

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin_edit', ['section' => 'faqs', 'id' => $faq->id]))
            ->assertOk()
            ->assertSee('<tabs-content value="seo_tab" force-mount>', false)
            ->assertDontSee('seo-suggestion-panel', false);
    }

    #[Test]
    public function without_a_language_selector_the_panel_follows_the_default_locale(): void
    {
        Config::set('app.locales', ['en' => 'English']);
        $news = News::factory()->create();

        $markup = new AdminForm()->getSeo($news, $this->editPanel('news', $news))->toHtml();

        $this->assertStringNotContainsString('<locale-tabs', $markup);
        $this->assertMatchesRegularExpression('/<seo-suggestion-panel\s+locale="en"/', $markup);
    }

    #[Test]
    public function next_to_fix_links_reopen_the_seo_locale_without_changing_the_content_selector(): void
    {
        $article = Article::factory()->create();
        $this->assertSame((string) $article->id, $this->editPanel('articles', $article)['recordId']);

        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin_edit', [
            'section' => 'articles', 'id' => $article->id, 'seo_locale' => 'it',
        ]))->assertOk();

        $this->assertMatchesRegularExpression('/<locale-tabs[^>]*heading="Search engines"[^>]*model-value="it"/', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/<locale-tabs[^>]*heading=""[^>]*model-value="it"/', $response->getContent());
        $this->get(route('admin_edit', ['section' => 'articles', 'id' => $article->id, 'seo_locale' => ['invalid']]))
            ->assertOk()->assertDontSee('model-value="invalid"', false);
    }

    /**
     * @return array<string, mixed>
     */
    private function editPanel(string $section, Article|News $record): array
    {
        $panel = $this->viewModel($section, $record)->data['seoSuggestion'];
        $this->assertIsArray($panel);

        return $panel;
    }

    private function viewModel(string $section, Article|News|Faq $record): AdminSectionViewModel
    {
        return AdminSectionViewModel::edit(AdminSectionContext::forSection($section), $record);
    }

    private function admin(): AdminUser
    {
        $admin = AdminUser::factory()->create(['locale' => 'en']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 1]));

        return $admin;
    }
}
