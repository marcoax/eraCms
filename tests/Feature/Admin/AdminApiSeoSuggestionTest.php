<?php

namespace Tests\Feature\Admin;

use App\eraCms\Domain\Admin\SeoSuggestion\Contracts\SeoSuggestionProvider;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionRequest;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionResult;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionSection;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\News;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

/**
 * The SEO Suggestion endpoint: three options for one locale from the current form
 * values, never a provider call for empty sources, Placeholder Content or a section
 * the admin user holds no role on.
 */
class AdminApiSeoSuggestionTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    private AdminUser $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSeoSuggestionSetting('1');
        $this->adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $this->adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
    }

    #[Test]
    public function it_answers_three_options_drawn_from_the_sources_within_the_configured_lengths(): void
    {
        Config::set('seotools.lara_setting.title', 30);
        Config::set('seotools.lara_setting.description', 60);

        $response = $this->suggest(['sources' => [
            'title' => 'Handmade <b>ceramic</b> bowls',
            'description' => '<p>Every bowl is thrown on the wheel in our workshop and glazed by hand.</p>',
        ]]);

        $response->assertOk()->assertJsonPath('data.verdict', 'ok')->assertJsonCount(3, 'data.options');
        foreach ($response->json('data.options') as $option) {
            $this->assertStringContainsString('Handmade ceramic bowls', $option['title'].' '.$option['description']);
            $this->assertStringNotContainsString('<', $option['title'].$option['description']);
            $this->assertLessThanOrEqual(30, mb_strlen($option['title']));
            $this->assertLessThanOrEqual(60, mb_strlen($option['description']));
        }
    }

    #[Test]
    public function the_options_stay_within_lengths_too_short_for_the_title_affixes(): void
    {
        Config::set('seotools.lara_setting.title', 8);
        Config::set('seotools.lara_setting.description', 12);
        $sources = ['title' => 'Handmade ceramic bowls', 'description' => 'Thrown on the wheel.'];
        $shown = $this->suggest(['sources' => $sources])->assertOk()->json('data.options');

        $regenerated = $this->suggest(['sources' => $sources, 'avoid' => $shown])->assertOk()->json('data.options');

        foreach ([...$shown, ...$regenerated] as $option) {
            $this->assertLessThanOrEqual(8, mb_strlen($option['title']));
            $this->assertLessThanOrEqual(12, mb_strlen($option['description']));
        }
    }

    #[Test]
    public function regenerate_avoids_the_options_already_shown(): void
    {
        $sources = ['title' => 'Handmade ceramic bowls', 'description' => 'Thrown on the wheel.'];
        $shown = $this->suggest(['sources' => $sources])->json('data.options');

        $response = $this->suggest(['sources' => $sources, 'avoid' => $shown]);

        $response->assertOk()->assertJsonCount(3, 'data.options');
        $this->assertSame([], array_intersect(
            array_column($shown, 'title'),
            array_column($response->json('data.options'), 'title'),
        ));
    }

    #[Test]
    public function the_provider_receives_the_normalized_configured_sources_of_the_locale(): void
    {
        $this->mockProvider()->shouldReceive('suggest')->once()
            ->with(Mockery::on(fn (SeoSuggestionRequest $request): bool => $request->sources === ['title' => 'Ciotole in ceramica', 'subtitle' => 'Fatte a mano']
                && $request->locale === 'it'
                && $request->avoid === [['title' => 'Old', 'description' => 'Shown before']]
                && $request->titleMaxLength === (int) config('seotools.lara_setting.title')
                && $request->descriptionMaxLength === (int) config('seotools.lara_setting.description')))
            ->andReturn(SeoSuggestionResult::insufficient('Too short'));

        $this->suggest([
            'locale' => 'it',
            'sources' => ['title' => ' <h1>Ciotole  in ceramica</h1> ', 'subtitle' => '<p>Fatte</p><p>a&nbsp;ma<em>no</em></p>', 'slug' => 'not-a-source', 'description' => '<p> </p>'],
            'avoid' => [['title' => 'Old', 'description' => 'Shown before', 'extra' => 'dropped']],
        ])->assertOk()->assertJsonPath('data', ['verdict' => 'insufficient', 'reason' => 'Too short', 'options' => []]);
    }

    #[Test]
    public function empty_sources_are_refused_without_calling_the_provider(): void
    {
        $this->mockProvider()->shouldNotReceive('suggest');

        $this->suggest(['sources' => ['title' => '<p>&nbsp;</p>', 'menu_title' => 'Not a source of the section']])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sources' => 'Fill in the content of this language before asking for SEO suggestions.']);
    }

    /**
     * @param  array<string, string>  $sources
     */
    #[Test]
    #[DataProvider('placeholderSources')]
    public function placeholder_content_in_the_current_values_is_refused_without_calling_the_provider(array $sources): void
    {
        $this->mockProvider()->shouldNotReceive('suggest');

        $this->suggest(['sources' => $sources])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sources' => 'The content of this language is not finished yet: replace the placeholder text before asking for SEO suggestions.']);
    }

    /** @return array<string, array{array<string, string>}> */
    public static function placeholderSources(): array
    {
        return [
            'in any source' => [['title' => 'Handmade bowls', 'description' => 'Lorem ipsum dolor sit amet']],
            'whatever the case' => [['title' => 'LOREM IPSUM']],
            'split by markup' => [['description' => '<p><strong>Lorem</strong>&nbsp;ipsum</p>']],
            'split inside a word by inline markup' => [['description' => '<p>Lo<strong>rem</strong> ipsum</p>']],
            'past the source budget' => [['title' => 'Handmade bowls', 'description' => str_repeat('Handmade bowls. ', 400).'Lorem ipsum']],
        ];
    }

    #[Test]
    public function the_placeholder_markers_come_from_the_configuration(): void
    {
        Config::set('eraCms.admin.seo_suggestion.placeholder_markers', ['testo da inserire']);

        $this->suggest(['sources' => ['title' => 'Testo da inserire']])->assertStatus(422);
        $this->suggest(['sources' => ['title' => 'Lorem ipsum']])->assertOk();
    }

    #[Test]
    public function placeholder_content_outside_the_configured_sources_does_not_block(): void
    {
        $this->suggest(['sources' => ['title' => 'Handmade bowls', 'menu_title' => 'Lorem ipsum']])
            ->assertOk()->assertJsonCount(3, 'data.options');
    }

    #[Test]
    public function a_section_the_admin_user_holds_no_role_on_is_forbidden_without_calling_the_provider(): void
    {
        Config::set('eraCms.admin.list.section.news.roles', ['su']);
        $this->mockProvider()->shouldNotReceive('suggest');

        $this->suggest(['section' => 'news'])->assertForbidden();
    }

    #[Test]
    public function the_roles_of_the_seo_suggestion_entry_decide_who_is_offered_it_and_default_to_every_role_on_the_section(): void
    {
        Config::set('eraCms.admin.list.section.news.roles', ['su', 'admin']);
        Config::set('eraCms.admin.list.section.news.seo_suggestion.roles', ['su']);
        $this->mockProvider()->shouldNotReceive('suggest');

        $this->suggest(['section' => 'news'])->assertForbidden();
        $this->nextToFix(['section' => 'news'])->assertForbidden();
        $this->assertNull(SeoSuggestionSection::forSection('news'));

        Config::set('eraCms.admin.list.section.news.seo_suggestion.roles', ['admin']);
        $this->assertNotNull(SeoSuggestionSection::forSection('news'));
        Config::set('eraCms.admin.list.section.news.seo_suggestion.roles', null);
        $this->assertNotNull(SeoSuggestionSection::forSection('news'));
    }

    #[Test]
    public function a_section_not_configured_for_seo_suggestions_is_forbidden(): void
    {
        $this->suggest(['section' => 'faqs'])->assertForbidden();
    }

    /** @return array<string, array{string|null}> */
    public static function disabledSettings(): array
    {
        return ['switched off' => ['0'], 'missing row' => [null]];
    }

    #[Test]
    #[DataProvider('disabledSettings')]
    public function every_section_is_not_found_when_the_feature_is_disabled(?string $setting): void
    {
        $this->setSeoSuggestionSetting($setting);

        $this->suggest()->assertNotFound();
    }

    #[Test]
    public function the_simulated_error_mode_answers_a_failure_message(): void
    {
        Config::set('eraCms.admin.seo_suggestion.simulated.mode', 'error');

        $this->suggest()->assertStatus(502)
            ->assertJson(['status' => 'KO', 'msg' => 'The SEO suggestions could not be generated. Try again.', 'data' => null]);
    }

    #[Test]
    public function a_successful_request_after_a_provider_failure_has_no_residual_error(): void
    {
        Config::set('eraCms.admin.seo_suggestion.simulated.mode', 'error');
        $this->suggest()->assertStatus(502)->assertJsonPath('status', 'KO');

        Config::set('eraCms.admin.seo_suggestion.simulated.mode', 'ok');

        $this->suggest()->assertOk()->assertJson([
            'status' => 'OK',
            'error' => '',
            'error_code' => '',
            'msg' => '',
            'message' => '',
        ])->assertJsonPath('data.verdict', 'ok')->assertJsonCount(3, 'data.options');
    }

    #[Test]
    public function a_provider_failure_after_success_has_no_residual_suggestions(): void
    {
        $this->suggest()->assertOk()->assertJsonPath('status', 'OK');

        Config::set('eraCms.admin.seo_suggestion.simulated.mode', 'error');

        $this->suggest()->assertStatus(502)->assertJson([
            'status' => 'KO',
            'msg' => 'The SEO suggestions could not be generated. Try again.',
            'data' => null,
        ]);
    }

    #[Test]
    public function the_simulated_insufficient_mode_answers_a_reason_and_no_options(): void
    {
        Config::set('eraCms.admin.seo_suggestion.simulated.mode', 'insufficient');

        $this->suggest()->assertOk()->assertJsonPath('data', [
            'verdict' => 'insufficient',
            'reason' => 'The content is too short to describe the page.',
            'options' => [],
        ]);
    }

    #[Test]
    public function an_answer_without_three_filled_options_is_a_failure(): void
    {
        $this->mockProvider()->shouldReceive('suggest')->once()
            ->andReturnUsing(fn (): SeoSuggestionResult => SeoSuggestionResult::ok([
                ['title' => 'One', 'description' => 'First'],
                ['title' => 'Two', 'description' => ''],
                ['title' => 'Three', 'description' => 'Third'],
            ]));

        $this->suggest()->assertStatus(502)->assertJsonPath('data', null);
    }

    #[Test]
    public function each_admin_user_is_limited_to_the_configured_generations_per_minute(): void
    {
        Config::set('eraCms.admin.seo_suggestion.rate_limit', 2);
        $this->suggest()->assertOk();
        $this->suggest()->assertOk();

        $this->suggest()->assertTooManyRequests()
            ->assertJson(['message' => 'Too many SEO suggestion requests. Wait a minute and try again.']);

        $otherUser = AdminUser::factory()->create(['locale' => 'en']);
        $otherUser->roles()->attach(Role::where('name', 'admin')->sole());
        $this->actingAs($otherUser, 'admin')->postJson(route('admin.api.seo_suggestion'), [
            'section' => 'articles',
            'locale' => 'en',
            'sources' => ['title' => 'Handmade ceramic bowls'],
        ])->assertOk();

        $this->travel(61)->seconds();
        $this->suggest()->assertOk();
    }

    #[Test]
    public function each_admin_user_is_limited_to_the_configured_generations_per_day(): void
    {
        Config::set('eraCms.admin.seo_suggestion.daily_limit', 2);
        $this->suggest()->assertOk();
        $this->suggest()->assertOk();
        $this->travel(61)->seconds();

        $this->suggest()->assertTooManyRequests()
            ->assertJson(['message' => 'Daily SEO suggestion limit reached. Try again tomorrow.']);

        $this->travel(1)->days();
        $this->suggest()->assertOk();
    }

    #[Test]
    #[DataProvider('avoidedOptionFields')]
    public function an_option_to_avoid_over_twice_the_recommended_length_is_refused(string $field): void
    {
        Config::set('seotools.lara_setting.'.$field, 10);
        $avoided = ['title' => 'Old', 'description' => 'Shown before'];

        $this->suggest(['avoid' => [[...$avoided, $field => str_repeat('a', 20)]]])->assertOk();
        $this->suggest(['avoid' => [[...$avoided, $field => str_repeat('a', 21)]]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('avoid.0.'.$field);
    }

    /** @return array<string, array{string}> */
    public static function avoidedOptionFields(): array
    {
        return ['title' => ['title'], 'description' => ['description']];
    }

    #[Test]
    public function the_locale_must_be_a_configured_one(): void
    {
        $this->suggest(['locale' => 'xx'])->assertStatus(422)->assertJsonValidationErrors('locale');
    }

    #[Test]
    public function next_to_fix_follows_actual_admin_list_order_skipping_complete_hidden_and_current_records(): void
    {
        $later = $this->seoArticle(50);
        $current = $this->seoArticle(10);
        $complete = $this->seoArticle(20, 'Title', 'Description');
        $hidden = $this->seoArticle(30, hidden: true);
        $next = $this->seoArticle(40, 'Title');
        $rows = $this->actingAs($this->adminUser, 'admin')->getJson(route('admin_list_data', ['section' => 'articles']))
            ->assertOk()->json('data.rows');

        $this->assertSame([(string) $current->id, (string) $complete->id, (string) $hidden->id, (string) $next->id, (string) $later->id], array_column($rows, 'id'));
        $this->nextToFix(['recordId' => (string) $current->id])->assertOk()
            ->assertJsonPath('data.complete', 1)->assertJsonPath('data.total', 5)
            ->assertJsonPath('data.nextUrl', route('admin_edit', ['section' => 'articles', 'id' => $next->id, 'seo_locale' => 'en']).'#seo_tab');
        $this->nextToFix(['recordId' => (string) $later->id])->assertOk()
            ->assertJsonPath('data.nextUrl', route('admin_edit', ['section' => 'articles', 'id' => $current->id, 'seo_locale' => 'en']).'#seo_tab');
    }

    #[Test]
    public function next_to_fix_and_the_list_break_date_ties_by_primary_key_across_batches(): void
    {
        // An index must not decide the order of records sharing the same date.
        DB::statement('CREATE INDEX news_published_at_id_desc ON news (published_at DESC, id DESC)');
        $news = News::factory()->count(1002)->create([
            'published_at' => '2026-01-01',
            'en' => ['title' => 'News', 'seo_title' => 'Title', 'seo_description' => 'Description', 'created_by' => 1, 'update_by' => 1],
        ]);
        foreach ($news->slice(999) as $record) {
            $record->translate('en')->forceFill(['seo_title' => '', 'seo_description' => '']);
            $record->save();
        }
        $current = $news[999];
        $next = $news[1000];
        $last = $news[1001];

        $rows = $this->actingAs($this->adminUser, 'admin')->getJson(route('admin_list_data', [
            'section' => 'news', 'per_page' => 100, 'page' => 11,
        ]))->assertOk()->json('data.rows');

        $this->assertSame([(string) $next->id, (string) $last->id], array_column($rows, 'id'));
        $this->nextToFix(['section' => 'news', 'recordId' => (string) $current->id])->assertOk()
            ->assertJsonPath('data.complete', 999)->assertJsonPath('data.total', 1002)
            ->assertJsonPath('data.nextUrl', route('admin_edit', ['section' => 'news', 'id' => $next->id, 'seo_locale' => 'en']).'#seo_tab');
    }

    #[Test]
    public function next_to_fix_respects_requested_order_and_the_selected_locales_saved_status(): void
    {
        Config::set('eraCms.admin.list.section.articles.field.sort', ['type' => 'integer', 'field' => 'sort', 'orderable' => true]);
        $first = $this->seoArticle(10, 'English title', 'English description');
        $current = $this->seoArticle(20);
        $last = $this->seoArticle(30);
        $last->translateOrNew('it')->forceFill(['seo_title' => 'Titolo', 'seo_description' => 'Descrizione']);
        $last->save();
        $ordering = ['orderBy' => ['sort'], 'orderType' => ['desc']];
        $this->actingAs($this->adminUser, 'admin')->getJson(route('admin_list_data', ['section' => 'articles', ...$ordering]))
            ->assertOk()->assertJsonPath('data.rows.0.id', (string) $last->id);

        $this->nextToFix(['recordId' => (string) $current->id, 'locale' => 'it', ...$ordering])->assertOk()
            ->assertJsonPath('data.complete', 1)->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.nextUrl', route('admin_edit', ['section' => 'articles', 'id' => $first->id, ...$ordering, 'seo_locale' => 'it']).'#seo_tab');
        $this->nextToFix(['recordId' => (string) $current->id, ...$ordering])->assertOk()
            ->assertJsonPath('data.complete', 1)
            ->assertJsonPath('data.nextUrl', route('admin_edit', ['section' => 'articles', 'id' => $last->id, ...$ordering, 'seo_locale' => 'en']).'#seo_tab');
    }

    #[Test]
    public function next_to_fix_returns_no_link_for_empty_sections_or_only_complete_hidden_and_current_records(): void
    {
        $this->nextToFix()->assertOk()->assertJsonPath('data', ['complete' => 0, 'total' => 0, 'nextUrl' => null]);
        $current = $this->seoArticle(1);
        $complete = $this->seoArticle(2, 'Title', 'Description');
        $this->seoArticle(3, hidden: true);

        $this->nextToFix(['recordId' => (string) $current->id])->assertOk()
            ->assertJsonPath('data', ['complete' => 1, 'total' => 3, 'nextUrl' => null]);
        $current->translateOrNew('en')->forceFill(['seo_title' => 'Saved title', 'seo_description' => 'Saved description']);
        $this->nextToFix(['recordId' => (string) $current->id])->assertOk()
            ->assertJsonPath('data.complete', 1);
        $current->save();
        $this->nextToFix(['recordId' => (string) $complete->id])->assertOk()
            ->assertJsonPath('data', ['complete' => 2, 'total' => 3, 'nextUrl' => null]);
    }

    #[Test]
    public function next_to_fix_is_section_scoped_even_when_sections_share_a_model(): void
    {
        Config::set('eraCms.admin.list.section.other_pages', [
            ...config('eraCms.admin.list.section.articles'), 'seo_suggestion' => ['fields' => ['title']], 'whereFilter' => 'locale="it" and sort > 10', 'orderBy' => 'sort', 'orderType' => 'asc',
        ]);
        $this->seoArticle(5);
        $next = $this->seoArticle(20);

        $this->nextToFix(['section' => 'other_pages'])->assertOk()->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.nextUrl', route('admin_edit', ['section' => 'other_pages', 'id' => $next->id, 'seo_locale' => 'en']).'#seo_tab');
    }

    #[Test]
    public function next_to_fix_rejects_unauthorized_sections_unknown_features_invalid_locales_and_invalid_ordering(): void
    {
        Config::set('eraCms.admin.list.section.articles.roles', ['su']);
        $this->nextToFix()->assertForbidden();
        Config::set('eraCms.admin.list.section.articles.roles', ['admin']);
        $this->nextToFix(['section' => 'does_not_exist'])->assertNotFound();
        $this->nextToFix(['section' => 'faqs'])->assertForbidden();
        $this->nextToFix(['locale' => 'xx'])->assertUnprocessable()->assertJsonValidationErrors('locale');
        $this->nextToFix(['recordId' => ['invalid']])->assertUnprocessable()->assertJsonValidationErrors('recordId');
        $this->nextToFix(['orderBy' => 'unknown'])->assertUnprocessable()->assertJsonValidationErrors('orderBy');
        $this->setSeoSuggestionSetting('0');
        $this->nextToFix()->assertNotFound();
    }

    #[Test]
    public function next_to_fix_requires_admin_authentication(): void
    {
        $this->getJson(route('admin.api.seo_next_to_fix', ['section' => 'articles', 'locale' => 'en']))->assertUnauthorized();
    }

    #[Test]
    public function next_to_fix_batches_queries_and_does_not_create_missing_translations(): void
    {
        $this->seoArticle(1);
        $section = SeoSuggestionSection::forSection('articles');
        DB::enableQueryLog();
        $section->nextToFix('fr', null, new Request);
        $oneCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        foreach (range(2, 25) as $sort) {
            $this->seoArticle($sort);
        }
        $translations = DB::table('article_translations')->count();
        DB::flushQueryLog();
        DB::enableQueryLog();

        $result = $section->nextToFix('fr', null, new Request);
        $manyCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(25, $result['total']);
        $this->assertSame($oneCount, $manyCount, "Query count grew from {$oneCount} to {$manyCount}");
        $this->assertSame(2, $manyCount);
        $this->assertSame($translations, DB::table('article_translations')->count());
    }

    private function seoArticle(int $sort, string $title = '', string $description = '', bool $hidden = false): Article
    {
        $article = Article::factory()->create(['sort' => $sort]);
        $article->translateOrNew('it')->title = 'Contenuto';
        $article->translateOrNew('en')->forceFill(['seo_title' => $title, 'seo_description' => $description, 'seo_no_index' => $hidden]);
        $article->save();

        return $article;
    }

    /** @param array<string, mixed> $parameters */
    private function nextToFix(array $parameters = []): TestResponse
    {
        return $this->actingAs($this->adminUser, 'admin')->getJson(route('admin.api.seo_next_to_fix', [
            'section' => 'articles', 'locale' => 'en', ...$parameters,
        ]));
    }

    /**
     * A provider double that can answer; tests declare what `suggest()` receives.
     */
    private function mockProvider(): MockInterface
    {
        $provider = $this->mock(SeoSuggestionProvider::class);
        $provider->allows('isAvailable')->andReturn(true);

        return $provider;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function suggest(array $payload = []): TestResponse
    {
        return $this->actingAs($this->adminUser, 'admin')->postJson(route('admin.api.seo_suggestion'), [
            'section' => 'articles',
            'locale' => 'en',
            'sources' => ['title' => 'Handmade ceramic bowls'],
            ...$payload,
        ]);
    }
}
