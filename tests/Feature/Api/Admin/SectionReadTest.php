<?php

namespace Tests\Feature\Api\Admin;

use App\eraCms\Api\Admin\V1\FieldNormalizer;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Searchable\SearchService;
use App\eraCms\Tools\ValueObject\Form\PasswordObject;
use App\Models\AdminUser;
use App\Models\Company;
use App\Models\Course;
use App\Models\Media;
use App\Models\News;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Fixtures\AdminApiNews;
use Tests\TestCase;

class SectionReadTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function missing_and_website_tokens_return_401(): void
    {
        $this->getJson('/api/admin/v1/news')->assertUnauthorized()->assertJsonPath('errors.0.status', '401');

        $this->withToken(User::factory()->create()->createToken('Website')->plainTextToken)
            ->getJson('/api/admin/v1/news')->assertUnauthorized();
    }

    #[Test]
    #[TestWith(['su', 200])]
    #[TestWith(['admin', 403])]
    public function section_roles_apply_to_index_and_show(string $role, int $status): void
    {
        $news = News::factory()->create();
        config(['eraCms.admin.list.section.news.roles' => ['editor']]);
        $this->authenticate($role);

        foreach (['/api/admin/v1/news', '/api/admin/v1/news/'.$news->id] as $url) {
            $response = $this->getJson($url)->assertStatus($status);
            if ($status === 403) {
                $response->assertJsonPath('errors.0.status', '403')
                    ->assertJsonPath('errors.0.detail', __('api.errors.access_denied'));
            }
        }
    }

    #[Test]
    public function unrestricted_sections_are_readable_but_select_roles_do_not_grant_access(): void
    {
        $section = config('eraCms.admin.list.section.news');
        unset($section['roles']);
        config(['eraCms.admin.list.section.news' => $section]);
        $this->authenticate('admin');
        $this->getJson('/api/admin/v1/news')->assertOk();

        config(['eraCms.admin.list.section.news.roles' => ['editor'], 'eraCms.admin.list.section.news.select_roles' => ['admin']]);
        $this->getJson('/api/admin/v1/news')->assertForbidden();
    }

    #[Test]
    #[TestWith(['missing-section'])]
    #[TestWith(['settings'])]
    #[TestWith(['domains'])]
    #[TestWith(['examples'])]
    #[TestWith(['custom_resources'])]
    #[TestWith(['media'])]
    #[TestWith(['adminusers'])]
    #[TestWith(['roles'])]
    public function unknown_and_excluded_sections_return_404_even_for_su(string $section): void
    {
        $this->authenticate('su');

        foreach (['/api/admin/v1/'.$section, '/api/admin/v1/'.$section.'/1'] as $url) {
            $this->getJson($url)->assertNotFound()
                ->assertHeader('Content-Type', 'application/vnd.api+json')
                ->assertJsonPath('errors.0.status', '404');
        }
    }

    #[Test]
    #[TestWith(['admin', false])]
    #[TestWith(['admin', true])]
    #[TestWith(['su', false])]
    #[TestWith(['su', true])]
    public function nested_model_paths_return_404_on_index_and_show(string $role, bool $show): void
    {
        $operator = $this->authenticate($role);
        $suffix = $show ? '/'.$operator->id : '';

        foreach (['adminusers', 'ai_generations.field_searchable.user_id'] as $section) {
            $this->getJson('/api/admin/v1/'.$section.$suffix)->assertNotFound()
                ->assertHeader('Content-Type', 'application/vnd.api+json')
                ->assertJsonPath('errors.0.status', '404');
        }
    }

    #[Test]
    public function configured_constraints_match_on_index_and_show_and_raw_admin_list_parameters_are_inert(): void
    {
        $draft = News::factory()->create(['is_active' => 0, 'en' => ['title' => 'Draft', 'created_by' => 1, 'update_by' => 1]]);
        $published = News::factory()->create(['is_active' => 1]);
        config(['eraCms.admin.list.section.news.whereFilter' => 'news.is_active = 0']);
        $this->authenticate('admin');

        $this->getJson('/api/admin/v1/news?title=nomatch&orderBy=unknown&orderType=desc')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', (string) $draft->id);
        $this->getJson('/api/admin/v1/news/'.$draft->id)->assertOk()->assertJsonPath('data.attributes.is_active', false);
        $this->getJson('/api/admin/v1/news/'.$published->id)->assertNotFound();
        $this->getJson('/api/admin/v1/news/abc')->assertNotFound();
    }

    #[Test]
    public function filters_narrow_the_index_through_the_section_search_fields_and_survive_in_pagination_links(): void
    {
        $news = collect([
            ['video' => 'alpha', 'published_at' => '2026-01-10', 'en' => ['title' => 'Primo', 'created_by' => 1, 'update_by' => 1]],
            ['video' => 'beta', 'published_at' => '2026-02-10', 'en' => ['title' => 'Secondo', 'created_by' => 1, 'update_by' => 1]],
            ['video' => 'alphabet', 'published_at' => '2026-03-10', 'en' => ['title' => 'Terzo', 'created_by' => 1, 'update_by' => 1]],
        ])->map(fn (array $attributes): News => News::factory()->create($attributes));
        config(['eraCms.admin.list.section.news.field_searchable.video' => ['type' => 'text', 'label' => 'video', 'field' => 'video']]);
        $this->authenticate('admin');
        $ids = fn (string $query): array => collect($this->getJson('/api/admin/v1/news?'.$query)->assertOk()->json('data'))->pluck('id')->all();

        $this->assertSame([(string) $news[2]->id, (string) $news[0]->id], $ids('filter[video]=alpha'));
        $this->assertSame([(string) $news[1]->id], $ids('filter[title]=econd'));
        $this->assertSame([(string) $news[1]->id, (string) $news[0]->id], $ids('filter[from_date]=2026-01-01&filter[to_date]=2026-02-28'));
        $this->assertSame([(string) $news[0]->id], $ids('filter[video]=alpha&filter[title]=Primo'));

        $response = $this->getJson('/api/admin/v1/news?filter[video]=alpha&per_page=1')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2);
        $this->assertStringContainsString('filter[video]=alpha', urldecode($response->json('links.next')));
        $this->assertStringContainsString('per_page=1', $response->json('links.next'));
        $this->getJson($response->json('links.next'))->assertOk()->assertJsonPath('data.0.id', (string) $news[0]->id);
    }

    #[Test]
    public function sort_orders_by_several_orderable_aliases_capped_like_the_admin_list_with_a_primary_key_tie_break(): void
    {
        $news = collect([
            ['published_at' => '2026-01-01', 'sort' => 2],
            ['published_at' => '2026-02-01', 'sort' => 1],
            ['published_at' => '2026-02-01', 'sort' => 1],
            ['published_at' => '2026-02-01', 'sort' => 0],
        ])->map(fn (array $attributes): News => News::factory()->create($attributes));
        foreach (['published_at', 'sort', 'created_at', 'updated_at'] as $alias) {
            config(['eraCms.admin.list.section.news.field.'.$alias.'.orderable' => true]);
        }
        $this->authenticate('admin');
        $ids = fn (string $query): array => collect($this->getJson('/api/admin/v1/news?'.$query)->assertOk()->json('data'))->pluck('id')->all();

        $this->assertSame([$news[3]->id, $news[1]->id, $news[2]->id, $news[0]->id], array_map('intval', $ids('sort=-published_at,sort')));
        $this->assertSame([$news[0]->id, $news[1]->id, $news[2]->id, $news[3]->id], array_map('intval', $ids('sort=published_at,-sort')));
        $this->assertSame([$news[1]->id, $news[2]->id, $news[3]->id, $news[0]->id], array_map('intval', $ids('')));

        DB::enableQueryLog();
        $response = $this->getJson('/api/admin/v1/news?sort=-published_at,sort,created_at,updated_at&per_page=2')->assertOk();
        $orderBy = collect(DB::getQueryLog())->pluck('query')->first(fn (string $sql): bool => str_contains($sql, 'order by'));
        DB::disableQueryLog();
        $this->assertStringContainsString('order by "published_at" desc, "sort" asc, "created_at" asc, "news"."id" asc', $orderBy);
        $this->assertStringNotContainsString('updated_at', $orderBy);
        $this->assertStringContainsString('sort=-published_at,sort,created_at,updated_at', urldecode($response->json('links.next')));
    }

    #[Test]
    public function unknown_hidden_and_role_denied_filters_and_sorts_return_the_same_json_api_422(): void
    {
        News::factory()->create();
        $this->authenticate('admin');
        $body = fn (string $query): array => $this->getJson('/api/admin/v1/news?'.$query)->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/vnd.api+json')->json();

        $unknownFilter = $body('filter[subtitle]=x');
        $this->assertSame('422', $unknownFilter['errors'][0]['status']);
        $this->assertSame(__('api.errors.unsupported_query_parameter'), $unknownFilter['errors'][0]['detail']);
        $this->assertSame(['parameter' => 'filter[subtitle]'], $unknownFilter['errors'][0]['source']);
        config(['eraCms.admin.list.section.news.field.updated_at.orderable' => false]);
        $unknownSort = $body('sort=-updated_at');
        $this->assertSame(['parameter' => 'sort'], $unknownSort['errors'][0]['source']);

        config([
            'eraCms.admin.list.section.news.field_searchable.subtitle' => ['type' => 'text', 'label' => 'subtitle', 'field' => 'subtitle'],
            'eraCms.admin.list.section.news.field_searchable.title.roles' => ['su'],
            'eraCms.admin.list.section.news.field.updated_at.orderable' => true,
            'eraCms.admin.list.section.news.field.published_at' => ['type' => 'date', 'field' => 'published_at', 'orderable' => true, 'roles' => ['su']],
        ]);
        $this->getJson('/api/admin/v1/news?filter[subtitle]=x&sort=-updated_at')->assertOk();
        $this->assertSame($unknownSort, $body('sort=published_at'));
        $reservedFilter = $body('filter[title]=x');
        $this->assertSame($unknownFilter['errors'][0]['detail'], $reservedFilter['errors'][0]['detail']);
        $this->assertSame(['parameter' => 'filter[title]'], $reservedFilter['errors'][0]['source']);

        $this->app->bind(News::class, AdminApiNews::class);
        $this->assertSame($unknownFilter, $body('filter[subtitle]=x'));
        $this->assertSame($unknownSort, $body('sort=-updated_at'));
        $this->authenticate('su');
        $this->assertSame($unknownFilter, $body('filter[subtitle]=x'));
        $this->assertSame($unknownSort, $body('sort=-updated_at'));
        $this->getJson('/api/admin/v1/news?filter[title]=x&sort=published_at')->assertOk();
    }

    #[Test]
    #[TestWith(['filter=title', 'filter'])]
    #[TestWith(['filter[title][]=x', 'filter[title]'])]
    #[TestWith(['filter[]=x', 'filter[0]'])]
    #[TestWith(['sort[]=published_at', 'sort'])]
    #[TestWith(['sort=published_at,,', 'sort'])]
    public function malformed_filter_and_sort_parameters_return_json_api_422(string $query, string $parameter): void
    {
        config(['eraCms.admin.list.section.news.field.published_at.orderable' => true]);
        $this->authenticate('admin');

        $this->getJson('/api/admin/v1/news?'.$query)->assertUnprocessable()
            ->assertJsonPath('errors.0.status', '422')->assertJsonPath('errors.0.source.parameter', $parameter)
            ->assertJsonMissingPath('errors.0.source.pointer');
    }

    #[Test]
    public function a_relation_filter_on_a_column_the_related_model_hides_returns_the_unknown_filter_422(): void
    {
        $tag = Tag::factory()->create(['slug' => 'secret-slug']);
        News::factory()->create()->tags()->attach($tag);
        $this->authenticate('su');
        $body = fn (string $query): array => $this->getJson('/api/admin/v1/news?'.$query)->assertUnprocessable()->json();

        $unknown = $body('filter[tag_slug]=secret-slug');
        config(['eraCms.admin.list.section.news.field_searchable.tag_slug' => ['type' => 'relation', 'relation' => 'tags', 'key' => 'slug', 'field' => 'title', 'label' => 'tag']]);
        $this->app->bind(News::class, AdminApiNews::class);
        $this->getJson('/api/admin/v1/news?filter[tag_slug]=secret-slug')->assertOk()->assertJsonCount(1, 'data');

        $hiddenSlugTag = new class extends Tag
        {
            protected $table = 'tags';

            protected $hidden = ['slug'];
        };
        $news = new class extends AdminApiNews
        {
            public static string $tagClass = Tag::class;

            public function tags(): BelongsToMany
            {
                return $this->belongsToMany(self::$tagClass, 'news_tag', 'news_id', 'tag_id');
            }
        };
        $news::$tagClass = $hiddenSlugTag::class;
        $this->app->bind(News::class, $news::class);
        $this->assertSame($unknown, $body('filter[tag_slug]=secret-slug'));
        $this->assertSame($unknown, $body('filter[tag_slug]=nomatch'));
    }

    #[Test]
    public function filters_and_sorts_on_fields_the_fieldspec_denies_return_the_unknown_422(): void
    {
        News::factory()->create(['published_at' => '2026-01-10', 'doc' => 'a.pdf', 'en' => ['title' => 'Title', 'description' => 'Secret', 'created_by' => 1, 'update_by' => 1]]);
        $this->app->bind(News::class, fn (): AdminApiNews => new class extends AdminApiNews
        {
            public function getFieldSpec(): array
            {
                $fields = parent::getFieldSpec();
                $fields['published_at']['roles'] = ['su'];

                return $fields;
            }
        });
        config(['eraCms.admin.list.section.news.field_searchable' => []]);
        $this->authenticate('admin');
        $body = fn (string $query): array => $this->getJson('/api/admin/v1/news?'.$query)->assertUnprocessable()->json();
        $unknown = collect(['filter[description]=Secret', 'filter[from_date]=2026-01-10', 'sort=doc', 'sort=when'])->mapWithKeys(fn (string $query): array => [$query => $body($query)]);

        config([
            'eraCms.admin.list.section.news.field_searchable.description' => ['type' => 'text', 'label' => 'description', 'field' => 'description'],
            'eraCms.admin.list.section.news.field_searchable.from_date' => ['type' => 'date_range', 'label' => 'from', 'field' => 'published_at'],
            'eraCms.admin.list.section.news.field_searchable.to_date' => ['type' => 'date_range', 'label' => 'to', 'field' => 'published_at'],
            'eraCms.admin.list.section.news.field.doc' => ['type' => 'text', 'field' => 'doc', 'orderable' => true],
            'eraCms.admin.list.section.news.field.when' => ['type' => 'date', 'field' => 'published_at', 'orderable' => true, 'order_field' => 'news.published_at'],
        ]);
        foreach ($unknown as $query => $expected) {
            $this->assertSame($expected, $body($query), $query);
        }

        $this->authenticate('su');
        $this->getJson('/api/admin/v1/news?filter[description]=Secret&filter[from_date]=2026-01-10&sort=when')->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame($unknown['sort=doc'], $body('sort=doc'));
    }

    #[Test]
    public function filters_on_table_qualified_columns_the_model_hides_return_the_unknown_422(): void
    {
        $tag = Tag::factory()->create(['slug' => 'secret-slug']);
        News::factory()->create(['published_at' => '2026-01-10'])->tags()->attach($tag);
        $hiddenSlugTag = new class extends Tag
        {
            protected $table = 'tags';

            protected $hidden = ['slug'];
        };
        $news = new class extends AdminApiNews
        {
            public static string $tagClass = Tag::class;

            public function tags(): BelongsToMany
            {
                return $this->belongsToMany(self::$tagClass, 'news_tag', 'news_id', 'tag_id');
            }

            public function getFieldSpec(): array
            {
                $fields = parent::getFieldSpec();
                $fields['published_at']['roles'] = ['su'];

                return $fields;
            }
        };
        $news::$tagClass = $hiddenSlugTag::class;
        $this->app->bind(News::class, $news::class);
        config(['eraCms.admin.list.section.news.field_searchable' => []]);
        $this->authenticate('admin');
        $body = fn (string $query): array => $this->getJson('/api/admin/v1/news?'.$query)->assertUnprocessable()->json();
        $queries = ['filter[tag_slug]=secret-slug', 'filter[from_date]=2026-01-10', 'filter[to_date]=2026-01-10', 'filter[from_date]=2026-01-01&filter[to_date]=2026-01-31'];
        $unknown = collect($queries)->mapWithKeys(fn (string $query): array => [$query => $body($query)]);

        config([
            'eraCms.admin.list.section.news.field_searchable.tag_slug' => ['type' => 'relation', 'relation' => 'tags', 'key' => 'tags.slug', 'field' => 'title', 'label' => 'tag'],
            'eraCms.admin.list.section.news.field_searchable.from_date' => ['type' => 'date_range', 'label' => 'from', 'field' => 'news.published_at'],
            'eraCms.admin.list.section.news.field_searchable.to_date' => ['type' => 'date_range', 'label' => 'to', 'field' => 'news.published_at'],
        ]);
        foreach ($unknown as $query => $expected) {
            $this->assertSame($expected, $body($query), $query);
        }

        $this->authenticate('su');
        $this->getJson('/api/admin/v1/news?filter[from_date]=2026-01-01&filter[to_date]=2026-01-31')->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame($unknown['filter[tag_slug]=secret-slug'], $body('filter[tag_slug]=secret-slug'));
    }

    #[Test]
    public function a_sort_alias_the_fieldspec_restricts_under_its_exact_dotted_key_returns_the_unknown_422(): void
    {
        News::factory()->create();
        $this->app->bind(News::class, fn (): AdminApiNews => new class extends AdminApiNews
        {
            public function getFieldSpec(): array
            {
                $fields = parent::getFieldSpec();
                $fields['restricted.title'] = new PasswordObject()->toArray();

                return $fields;
            }
        });
        $this->authenticate('su');
        $body = fn (string $query): array => $this->getJson('/api/admin/v1/news?'.$query)->assertUnprocessable()->json();

        $unknown = $body('sort=restricted.title');
        $columns = config('eraCms.admin.list.section.news.field');
        $columns['restricted.title'] = ['type' => 'text', 'field' => 'title', 'orderable' => true, 'order_field' => 'news.title'];
        config(['eraCms.admin.list.section.news.field' => $columns]);
        $this->assertSame($unknown, $body('sort=restricted.title'));
    }

    #[Test]
    #[TestWith(['filter[from_date]=not-a-date', 'filter[from_date]'])]
    #[TestWith(['filter[from_date]=2026-01-01&filter[to_date]=31/31/2026', 'filter[to_date]'])]
    public function invalid_date_filters_return_json_api_422_instead_of_failing(string $query, string $parameter): void
    {
        News::factory()->create(['published_at' => '2026-01-10']);
        $this->authenticate('admin');

        $this->getJson('/api/admin/v1/news?'.$query)->assertUnprocessable()
            ->assertJsonPath('errors.0.status', '422')->assertJsonPath('errors.0.source.parameter', $parameter)
            ->assertJsonPath('errors.0.detail', __('api.errors.unsupported_query_parameter'));
        $this->getJson('/api/admin/v1/news?filter[from_date]=10/01/2026')->assertOk()->assertJsonCount(1, 'data');
    }

    #[Test]
    public function a_search_field_of_unknown_type_does_not_break_filters_on_the_other_fields(): void
    {
        $news = collect(['example', 'other'])->map(fn (string $title): News => News::factory()->create(['en' => ['title' => $title, 'created_by' => 1, 'update_by' => 1]]));
        config(['eraCms.admin.list.section.news.field_searchable' => [
            'title' => ['type' => 'text', 'label' => 'title', 'field' => 'title'],
            'unused' => ['type' => 'unknown', 'label' => 'unused', 'field' => 'video'],
        ]]);
        $this->authenticate('admin');

        $this->getJson('/api/admin/v1/news?filter[title]=example')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', (string) $news[0]->id);
    }

    #[Test]
    #[TestWith(['companies', Company::class])]
    public function uuid_records_listed_by_index_are_readable_with_the_same_configured_constraints(string $section, string $modelClass): void
    {
        $included = $modelClass::factory()->create(['is_active' => 0]);
        $excluded = $modelClass::factory()->create(['is_active' => 1]);
        config(['eraCms.admin.list.section.'.$section.'.whereFilter' => $included->getTable().'.is_active = 0']);
        $this->authenticate('admin');

        $this->getJson('/api/admin/v1/'.$section)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $included->id)->assertJsonPath('data.0.type', $section);
        $this->getJson('/api/admin/v1/'.$section.'/'.$included->id)->assertOk()
            ->assertJsonPath('data.id', $included->id)->assertJsonPath('data.attributes.is_active', false);
        $this->getJson('/api/admin/v1/'.$section.'/'.$excluded->id)->assertNotFound()
            ->assertJsonPath('errors.0.status', '404');
    }

    #[Test]
    #[TestWith(['abc'])]
    #[TestWith(['12abc'])]
    #[TestWith(['999999999999999999999999999999'])]
    #[TestWith(['not-a-valid-uuid'])]
    public function invalid_or_missing_record_identifiers_return_json_api_404(string $id): void
    {
        $this->authenticate('admin');

        $this->getJson('/api/admin/v1/news/'.$id)->assertNotFound()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('errors.0.status', '404');
    }

    #[Test]
    public function non_su_cannot_read_superusers_when_an_installation_enables_the_section(): void
    {
        $superuser = $this->operator('su');
        $admin = $this->authenticate('admin');
        config(['eraCms.admin.list.section.adminusers.api' => true]);

        $this->getJson('/api/admin/v1/adminusers')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $admin->id);
        $this->getJson('/api/admin/v1/adminusers/'.$superuser->id)->assertNotFound();
        $this->getJson('/api/admin/v1/adminusers/'.$admin->id)->assertOk()
            ->assertJsonMissingPath('data.attributes.password');
    }

    #[Test]
    public function negotiated_translations_and_missing_translations_survive_translated_ordering(): void
    {
        $missing = News::factory()->create(['en' => ['title' => 'English only', 'created_by' => 1, 'update_by' => 1]]);
        $translated = News::factory()->create(['en' => ['title' => 'English', 'created_by' => 1, 'update_by' => 1], 'it' => ['title' => 'Italiano', 'created_by' => 1, 'update_by' => 1]]);
        config(['eraCms.admin.list.section.news.orderBy' => 'title,subtitle']);
        $this->authenticate('admin');

        $response = $this->withHeader('Accept-Language', 'it-IT,it;q=0.9,en;q=0.5')
            ->getJson('/api/admin/v1/news')->assertOk()->assertHeader('Content-Language', 'it')
            ->assertJsonPath('meta.locale', 'it')->assertJsonPath('meta.available_locales', array_keys(config('app.locales')))
            ->assertJsonCount(2, 'data');
        $rows = collect($response->json('data'))->keyBy('id');
        $this->assertNull($rows[(string) $missing->id]['attributes']['title']);
        $this->assertSame('Italiano', $rows[(string) $translated->id]['attributes']['title']);
        $this->getJson('/api/admin/v1/news/'.$missing->id)->assertOk()->assertJsonPath('data.attributes.title', null)
            ->assertJsonPath('data.attributes.seo_title', null)->assertJsonPath('data.attributes.seo_description', null);

        $defaultQuery = new SearchService(new News, AdminSectionConfig::forSection('news'))->handle(new Request);
        $this->assertSame([$translated->id], $defaultQuery->get()->modelKeys());
    }

    #[Test]
    #[TestWith([0, false])]
    #[TestWith([1, true])]
    public function missing_translated_booleans_remain_null_on_index_and_show(int $seoNoIndex, bool $expected): void
    {
        $product = Product::factory()->create([
            'en' => ['title' => 'English only', 'seo_no_index' => $seoNoIndex],
        ]);
        $this->authenticate('admin');

        $this->withHeader('Accept-Language', 'it')->getJson('/api/admin/v1/products')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.attributes.seo_no_index', null);
        $this->getJson('/api/admin/v1/products/'.$product->id)->assertOk()
            ->assertJsonPath('data.attributes.seo_no_index', null);

        $this->withHeader('Accept-Language', 'en')->getJson('/api/admin/v1/products')->assertOk()
            ->assertJsonPath('data.0.attributes.seo_no_index', $expected);
        $this->getJson('/api/admin/v1/products/'.$product->id)->assertOk()
            ->assertJsonPath('data.attributes.seo_no_index', $expected);
    }

    #[Test]
    public function fieldspec_is_per_record_normalized_and_never_leaks_hidden_or_role_denied_fields(): void
    {
        $this->app->bind(News::class, AdminApiNews::class);
        $draft = News::factory()->create([
            'is_active' => 0, 'sort' => 3, 'published_at' => '2026-09-08',
            'video' => '<b>raw</b>', 'link' => '{"enabled":true}',
            'en' => ['title' => 'Title', 'subtitle' => 'Hidden', 'description' => '<p>Secret</p>', 'seo_title' => 'SEO', 'created_by' => 1, 'update_by' => 1],
        ]);
        $published = News::factory()->create(['is_active' => 1]);
        $this->authenticate('admin');
        AdminApiNews::$fieldSpecCalls = 0;

        $response = $this->getJson('/api/admin/v1/news')->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.api+json')->assertJsonPath('jsonapi.version', '1.1');
        $this->assertSame(2, AdminApiNews::$fieldSpecCalls);
        $rows = collect($response->json('data'))->keyBy('id');
        $attributes = $rows[(string) $draft->id]['attributes'];
        $this->assertSame('news', $rows[(string) $draft->id]['type']);
        $this->assertSame((string) $draft->id, $rows[(string) $draft->id]['id']);
        $this->assertSame('2026-09-08', $attributes['published_at']);
        $this->assertArrayNotHasKey('date_start', $attributes);
        $this->assertSame(3, $attributes['sort']);
        $this->assertFalse($attributes['is_active']);
        $this->assertTrue($rows[(string) $published->id]['attributes']['is_active']);
        $this->assertSame('<b>raw</b>', $attributes['video']);
        $this->assertSame(['enabled' => true], $attributes['link']);
        $this->assertSame('SEO', $attributes['seo_title']);
        $this->assertFalse($attributes['seo_no_index']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T.*Z$/', $attributes['created_at']);
        foreach (['id', 'subtitle', 'description', 'doc', 'abstract', 'image_media_id', 'tag', 'updated_at'] as $key) {
            $this->assertArrayNotHasKey($key, $attributes);
        }
        $this->assertArrayNotHasKey('video', $rows[(string) $published->id]['attributes']);
        $this->getJson('/api/admin/v1/news/'.$draft->id)->assertOk()->assertJsonPath('data.attributes', $attributes);
        $this->getJson('/api/admin/v1/news/'.$draft->id.'?fields[news]=title,subtitle,description,doc,abstract')
            ->assertOk()->assertJsonPath('data.attributes', ['title' => 'Title']);
    }

    #[Test]
    public function operator_is_bound_to_admin_guard_for_dynamic_fieldspec_and_restored_afterwards(): void
    {
        $news = News::factory()->create(['en' => ['title' => 'Title', 'description' => '<p>Visible HTML</p>', 'created_by' => 1, 'update_by' => 1]]);
        $this->app->bind(News::class, AdminApiNews::class);
        $previous = $this->operator('admin');
        $this->authenticate('su');
        Auth::guard('admin')->setUser($previous);

        $this->getJson('/api/admin/v1/news/'.$news->id)->assertOk()
            ->assertJsonPath('data.attributes.description', '<p>Visible HTML</p>');
        $this->assertSame($previous, Auth::guard('admin')->user());
        $this->getJson('/api/admin/v1/unknown')->assertNotFound();
        $this->assertSame($previous, Auth::guard('admin')->user());
    }

    #[Test]
    public function sparse_fieldsets_use_section_type_and_configured_normalizers_are_used(): void
    {
        News::factory()->create(['sort' => 12, 'is_active' => 1]);
        config(['eraCms.api.fields.normalizers.number' => [FieldNormalizer::class, 'text']]);
        $this->authenticate('admin');

        $response = $this->getJson('/api/admin/v1/news?fields[news]=sort,is_active')->assertOk();
        $this->assertSame(['sort' => '12', 'is_active' => true], $response->json('data.0.attributes'));
    }

    #[Test]
    #[TestWith([0, false])]
    #[TestWith([1, true])]
    public function is_active_stays_boolean_under_a_custom_boolean_normalizer(int $isActive, bool $expected): void
    {
        Product::factory()->create(['is_active' => $isActive, 'en' => ['seo_no_index' => 1]]);
        config(['eraCms.api.fields.normalizers.boolean' => [FieldNormalizer::class, 'text']]);
        $this->authenticate('admin');

        $response = $this->getJson('/api/admin/v1/products?fields[products]=is_active,seo_no_index')->assertOk();

        $response->assertJsonPath('data.0.attributes.is_active', $expected)
            ->assertJsonPath('data.0.attributes.seo_no_index', '1');
    }

    #[Test]
    public function pagination_has_language_meta_links_and_preserves_client_page_size(): void
    {
        News::factory()->count(3)->create();
        config(['eraCms.admin.list.section.news.item_per_pages' => 1]);
        $this->authenticate('admin');

        $response = $this->getJson('/api/admin/v1/news?per_page=2')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)->assertJsonPath('meta.total', 3)->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.locale', 'en')->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']]);
        $this->assertStringContainsString('per_page=2', $response->json('links.next'));
        $this->getJson('/api/admin/v1/news')->assertOk()->assertJsonPath('meta.per_page', 10);
    }

    #[Test]
    #[TestWith(['0'])]
    #[TestWith(['101'])]
    #[TestWith(['1.5'])]
    #[TestWith(['abc'])]
    public function invalid_page_sizes_return_json_api_422(string $size): void
    {
        $this->authenticate('admin');

        $this->getJson('/api/admin/v1/news?per_page='.$size)->assertUnprocessable()
            ->assertJsonPath('errors.0.status', '422')->assertJsonPath('errors.0.source.pointer', '/data/attributes/per_page');
    }

    #[Test]
    public function admin_limiter_replaces_api_limiter_and_is_shared_by_tokens_not_operators(): void
    {
        config(['eraCms.api.routes.admin.rate_limit' => 2]);
        $operator = $this->authenticate('admin');
        RateLimiter::for('api', fn () => Limit::perMinute(1)->by('must-not-apply'));
        $secondToken = $operator->createToken('Second')->plainTextToken;

        $this->getJson('/api/admin/v1/news')->assertOk();
        $this->withToken($secondToken)->getJson('/api/admin/v1/news')->assertOk();
        $this->getJson('/api/admin/v1/news')->assertTooManyRequests()->assertHeader('Retry-After')
            ->assertJsonPath('errors.0.status', '429');
        $this->authenticate('admin');
        $this->getJson('/api/admin/v1/news')->assertOk();
    }

    #[Test]
    public function website_sessions_return_401_without_consuming_the_same_id_operator_quota(): void
    {
        $this->freezeTime();
        config(['eraCms.api.routes.admin.rate_limit' => 2]);
        $operator = $this->operator('admin');
        $websiteUser = User::factory()->create(['id' => $operator->id]);
        $this->actingAs($websiteUser, 'web')->withHeader('Referer', 'http://localhost');

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->getJson('/api/admin/v1/news')->assertUnauthorized()
                ->assertJsonPath('errors.0.status', '401');
        }

        Auth::guard('web')->logout();
        $this->app['auth']->forgetGuards();
        $this->withToken($operator->createToken('Read')->plainTextToken);
        $this->getJson('/api/admin/v1/news')->assertOk();
        $this->getJson('/api/admin/v1/news')->assertOk();
        $this->getJson('/api/admin/v1/news')->assertTooManyRequests()
            ->assertJsonPath('errors.0.status', '429');
    }

    #[Test]
    public function fieldspec_work_and_queries_are_bounded_on_a_hundred_record_page(): void
    {
        // Sanctum writes `last_used_at` only when the second changes: a tick between two requests would add a query to one of them.
        $this->freezeSecond();
        $this->app->bind(News::class, AdminApiNews::class);
        News::factory()->count(100)->create();
        $this->authenticate('admin');
        $measurements = [];
        $this->getJson('/api/admin/v1/news?per_page=1')->assertOk();

        foreach ([1, 100] as $size) {
            $this->app['auth']->forgetGuards();
            AdminApiNews::$fieldSpecCalls = 0;
            AdminApiNews::$fieldSpecNanoseconds = 0;
            DB::enableQueryLog();
            DB::flushQueryLog();
            $start = hrtime(true);
            $response = $this->getJson('/api/admin/v1/news?per_page='.$size)->assertOk()->assertJsonCount($size, 'data');
            $elapsed = (hrtime(true) - $start) / 1e6;
            $measurements[$size] = ['queries' => count(DB::getQueryLog()), 'fieldspec_calls' => AdminApiNews::$fieldSpecCalls,
                'milliseconds' => round($elapsed, 2), 'fieldspec_ms' => round(AdminApiNews::$fieldSpecNanoseconds / 1e6, 2),
                'bytes' => strlen($response->getContent())];
            DB::disableQueryLog();
            $this->assertSame($size, AdminApiNews::$fieldSpecCalls);
        }

        fwrite(STDERR, "\nAdmin API profile: ".json_encode($measurements)."\n");
        $this->assertSame($measurements[1]['queries'], $measurements[100]['queries']);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $start = hrtime(true);
        $baseline = new SearchService(new News, AdminSectionConfig::forSection('news'))->handle(new Request)->paginate(100);
        $elapsed = (hrtime(true) - $start) / 1e6;
        $this->assertCount(100, $baseline);
        fwrite(STDERR, 'Base-compatible list query (no API serialization/auth): '.json_encode([
            'queries' => count(DB::getQueryLog()), 'milliseconds' => round($elapsed, 2), 'rows' => $baseline->count(),
        ])."\n");
        DB::disableQueryLog();
    }

    #[Test]
    public function relations_are_served_as_translated_leaves_only_when_included(): void
    {
        $tag = Tag::factory()->create(['en' => ['title' => 'Tag EN'], 'it' => ['title' => 'Tag IT']]);
        $news = News::factory()->create();
        $news->tags()->attach($tag);
        $this->authenticate('admin');

        $plain = $this->getJson('/api/admin/v1/news/'.$news->id)->assertOk()
            ->assertJsonMissingPath('data.relationships')->assertJsonMissingPath('included');
        $this->assertArrayNotHasKey('tag', $plain->json('data.attributes'));

        $this->withHeader('Accept-Language', 'it')->getJson('/api/admin/v1/news?include=tags')->assertOk()
            ->assertJsonPath('data.0.relationships.tags.data', [['id' => (string) $tag->id, 'type' => 'tags']])
            ->assertJsonPath('included', [['id' => (string) $tag->id, 'type' => 'tags', 'attributes' => ['label' => 'Tag IT']]]);
        $this->withHeader('Accept-Language', 'en')->getJson('/api/admin/v1/news/'.$news->id.'?include=tags.news')->assertOk()
            ->assertJsonPath('included', [['id' => (string) $tag->id, 'type' => 'tags', 'attributes' => ['label' => 'Tag EN']]]);
    }

    #[Test]
    public function a_relation_denied_by_field_roles_is_refused_like_an_unknown_include(): void
    {
        $this->app->bind(News::class, AdminApiNews::class);
        $news = News::factory()->create();
        $news->tags()->attach(Tag::factory()->create());

        foreach (['/api/admin/v1/news', '/api/admin/v1/news/'.$news->id] as $url) {
            $this->authenticate('su');
            $this->getJson($url.'?include=tags')->assertOk()->assertJsonPath('included.0.type', 'tags');

            $this->authenticate('admin');
            $denied = $this->getJson($url.'?include=tags')->assertUnprocessable()->json();
            $this->assertSame(['parameter' => 'include'], $denied['errors'][0]['source']);
            $this->assertSame($denied, $this->getJson($url.'?include=unknown')->assertUnprocessable()->json());
        }
    }

    #[Test]
    #[TestWith(['unknown'])]
    #[TestWith(['translations'])]
    #[TestWith(['tags,media'])]
    public function undeclared_includes_return_json_api_422_without_loading_them(string $include): void
    {
        $news = News::factory()->create();
        $this->authenticate('admin');
        DB::enableQueryLog();

        foreach (['/api/admin/v1/news', '/api/admin/v1/news/'.$news->id] as $url) {
            $this->getJson($url.'?include='.$include)->assertUnprocessable()
                ->assertHeader('Content-Type', 'application/vnd.api+json')
                ->assertJsonPath('errors.0.status', '422')->assertJsonPath('errors.0.source.parameter', 'include');
        }

        $this->assertNotContains(true, array_map(fn (array $query): bool => str_contains($query['query'], 'from "media"'), DB::getQueryLog()));
        DB::disableQueryLog();
    }

    #[Test]
    public function section_list_relations_are_not_eager_loaded_unless_included(): void
    {
        $this->app->bind(News::class, AdminApiNews::class);
        $news = News::factory()->create();
        $news->tags()->attach(Tag::factory()->create());
        $this->authenticate('su');

        foreach (['/api/admin/v1/news', '/api/admin/v1/news/'.$news->id] as $url) {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->getJson($url)->assertOk()->assertJsonMissingPath('included');
            $this->assertNotContains(true, array_map(fn (array $logged): bool => str_contains($logged['query'], '"news_tag"'), DB::getQueryLog()));
            DB::disableQueryLog();
        }
    }

    #[Test]
    #[TestWith(['hidden'])]
    #[TestWith(['not visible'])]
    public function an_included_label_the_related_model_hides_is_null(string $protection): void
    {
        $this->app->bind(News::class, fn (): AdminApiNews => new class extends AdminApiNews
        {
            public function getFieldSpec(): array
            {
                $fields = parent::getFieldSpec();
                $fields['tag']['label_key'] = 'slug';

                return $fields;
            }
        });
        Tag::retrieved(fn (Tag $tag): Tag => $protection === 'hidden' ? $tag->makeHidden('slug') : $tag->setVisible(['id', 'title']));
        $tag = Tag::factory()->create(['slug' => 'secret-slug']);
        News::factory()->create()->tags()->attach($tag);
        $this->authenticate('su');

        $response = $this->getJson('/api/admin/v1/news?include=tags')->assertOk()
            ->assertJsonPath('included', [['id' => (string) $tag->id, 'type' => 'tags', 'attributes' => ['label' => null]]]);
        $this->assertStringNotContainsString('secret-slug', $response->getContent());
    }

    #[Test]
    public function cover_image_is_the_image_pair_with_media_on_include_and_null_without_placeholder(): void
    {
        $this->fakeImageStorage();
        Storage::disk('media')->put('images/cover.jpg', UploadedFile::fake()->image('cover.jpg', 800, 600)->get());
        $media = Media::factory()->create(['file_name' => 'cover.jpg']);
        $withCover = News::factory()->create(['image_media_id' => $media->id]);
        $withoutCover = News::factory()->create(['image_media_id' => null]);
        $this->authenticate('admin');

        $response = $this->getJson('/api/admin/v1/news/'.$withCover->id.'?include=imageMedia')->assertOk()
            ->assertJsonPath('data.relationships.imageMedia.data', ['id' => (string) $media->id, 'type' => 'media'])
            ->assertJsonPath('included.0.attributes.url', 'http://eracms.test/images/cover.jpg');
        $this->assertStringContainsString('/cover_jpg_', $response->json('data.attributes.image'));
        $this->assertStringContainsString('/cover_jpg_', $response->json('data.attributes.thumbnail'));
        $this->assertNotSame($response->json('data.attributes.image'), $response->json('data.attributes.thumbnail'));
        $this->assertArrayNotHasKey('image_media_id', $response->json('data.attributes'));
        $this->getJson('/api/admin/v1/news/'.$withoutCover->id)->assertOk()
            ->assertJsonPath('data.attributes.image', null)->assertJsonPath('data.attributes.thumbnail', null);
    }

    #[Test]
    public function the_image_pair_stays_absolute_when_the_asset_origin_is_relative(): void
    {
        // ASSET_URL=/ as the container hands it over: useAssetOrigin() would normalise '/' away
        (fn () => $this->assetRoot = '/')->call(URL::getFacadeRoot());
        $this->fakeImageStorage();
        Storage::disk('media')->put('images/cover.jpg', UploadedFile::fake()->image('cover.jpg', 800, 600)->get());
        $news = News::factory()->create(['image_media_id' => Media::factory()->create(['file_name' => 'cover.jpg'])->id]);
        $this->authenticate('admin');

        $response = $this->getJson('/api/admin/v1/news/'.$news->id)->assertOk();

        $this->assertStringStartsWith('http://eracms.test/', $response->json('data.attributes.image'));
        $this->assertStringStartsWith('http://eracms.test/', $response->json('data.attributes.thumbnail'));
    }

    #[Test]
    public function image_column_is_the_image_pair_without_the_stored_path_or_a_relationship(): void
    {
        $this->fakeImageStorage();
        Storage::disk('media')->put('images/products/shot.jpg', UploadedFile::fake()->image('shot.jpg', 800, 600)->get());
        $product = Product::factory()->create(['image' => 'shot.jpg']);
        $this->authenticate('admin');

        $response = $this->getJson('/api/admin/v1/products/'.$product->id)->assertOk();
        $this->getJson('/api/admin/v1/products/'.$product->id.'?include=imageMedia')->assertUnprocessable()
            ->assertJsonPath('errors.0.source.parameter', 'include');
        $this->assertStringContainsString('/products/shot_jpg_', $response->json('data.attributes.image'));
        $this->assertStringContainsString('/products/shot_jpg_', $response->json('data.attributes.thumbnail'));
    }

    #[Test]
    public function upload_fields_serve_their_public_url_or_null(): void
    {
        $withDoc = News::factory()->create(['doc' => 'brochure.pdf']);
        $withoutDoc = News::factory()->create(['doc' => null]);
        $company = Company::factory()->create(['logo' => 'acme.png', 'country_code' => 'IT']);
        $this->authenticate('admin');

        $this->getJson('/api/admin/v1/news/'.$withDoc->id)->assertOk()
            ->assertJsonPath('data.attributes.doc', 'http://eracms.test/media/docs/news/brochure.pdf');
        $this->getJson('/api/admin/v1/news/'.$withoutDoc->id)->assertOk()->assertJsonPath('data.attributes.doc', null);
        $this->getJson('/api/admin/v1/companies/'.$company->id)->assertOk()
            ->assertJsonPath('data.attributes.logo', 'http://eracms.test/media/images/company/acme.png')
            ->assertJsonPath('data.attributes.country_code', 'IT');
    }

    #[Test]
    public function a_belongs_to_field_keyed_by_its_foreign_key_is_served_as_a_relationship(): void
    {
        $course = Course::factory()->create();
        $this->authenticate('su');

        $this->getJson('/api/admin/v1/courses/'.$course->id.'?include=category')->assertOk()
            ->assertJsonMissingPath('data.attributes.category_id')
            ->assertJsonPath('data.relationships.category.data', ['id' => (string) $course->category_id, 'type' => 'categories'])
            ->assertJsonPath('included.0.attributes.label', $course->category->title);
    }

    #[Test]
    public function a_relation_field_without_an_eloquent_method_keeps_its_stored_value(): void
    {
        $operator = $this->authenticate('su');
        $operator->update(['locale' => 'it']);
        config(['eraCms.admin.list.section.adminusers.api' => true]);

        $this->getJson('/api/admin/v1/adminusers/'.$operator->id)->assertOk()
            ->assertJsonPath('data.attributes.locale', 'it');
        $this->getJson('/api/admin/v1/adminusers/'.$operator->id.'?include=locale')->assertUnprocessable()
            ->assertJsonPath('errors.0.source.parameter', 'include');
    }

    #[Test]
    public function an_index_page_with_includes_runs_the_same_queries_for_one_and_twenty_records(): void
    {
        // Sanctum writes `last_used_at` only when the second changes: a tick between two requests would add a query to one of them.
        $this->freezeSecond();
        $this->fakeImageStorage();
        Storage::disk('media')->put('images/cover.jpg', UploadedFile::fake()->image('cover.jpg')->get());
        $tags = Tag::factory()->count(3)->create();
        News::factory()->count(20)->create()->each(function (News $news) use ($tags): void {
            $news->update(['image_media_id' => Media::factory()->create(['model_id' => $news->id, 'file_name' => 'cover.jpg'])->id]);
            $news->tags()->attach($tags->random(2));
        });
        $this->authenticate('admin');
        $this->getJson('/api/admin/v1/news?per_page=1')->assertOk();
        $queries = [];

        foreach ([1, 20] as $size) {
            $this->app['auth']->forgetGuards();
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->getJson('/api/admin/v1/news?per_page='.$size.'&include=tags,imageMedia')->assertOk()
                ->assertJsonCount($size, 'data')->assertJsonPath('data.'.($size - 1).'.relationships.imageMedia.data.type', 'media');
            $queries[$size] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }

        $this->assertSame($queries[1], $queries[20]);
    }

    #[Test]
    public function api_hidden_keys_drop_what_derives_from_them_and_are_neither_filterable_nor_sortable_even_for_su(): void
    {
        $news = News::factory()->create(['is_active' => 1]);
        $news->tags()->attach(Tag::factory()->create());
        config([
            'eraCms.admin.list.section.news.field.created_at.orderable' => true,
            'eraCms.admin.list.section.news.field_searchable.tag_slug' => ['type' => 'relation', 'relation' => 'tags', 'key' => 'slug', 'field' => 'title', 'label' => 'tag'],
        ]);
        $this->authenticate('su');
        $show = '/api/admin/v1/news/'.$news->id.'?include=tags,imageMedia';
        $derived = ['title', 'is_active', 'image', 'thumbnail', 'created_at'];

        $served = $this->getJson($show)->assertOk();
        $this->assertEqualsCanonicalizing(['tags', 'imageMedia'], array_keys($served->json('data.relationships')));
        $this->assertSame($derived, array_values(array_intersect($derived, array_keys($served->json('data.attributes')))));
        $this->getJson('/api/admin/v1/news?filter[title]=x&filter[tag_slug]=x&sort=-created_at')->assertOk();
        $unknownFilter = $this->getJson('/api/admin/v1/news?filter[subtitle]=x')->assertUnprocessable()->json('errors.0');
        $unknownSort = $this->getJson('/api/admin/v1/news?sort=-subtitle')->assertUnprocessable()->json();

        config(['eraCms.admin.list.section.news.api_hidden' => ['title', 'is_active', 'image_media_id', 'tag', 'created_at']]);
        foreach (['tags', 'imageMedia'] as $include) {
            $this->getJson('/api/admin/v1/news/'.$news->id.'?include='.$include)->assertUnprocessable()
                ->assertJsonPath('errors.0.source.parameter', 'include');
        }
        $attributes = $this->getJson('/api/admin/v1/news/'.$news->id)->assertOk()->json('data.attributes');
        $this->assertSame([], array_values(array_intersect($derived, array_keys($attributes))));
        $this->assertSame($news->slug, $attributes['slug']);
        $this->getJson('/api/admin/v1/news')->assertOk()->assertJsonPath('data.0.attributes', $attributes);

        foreach (['filter[title]', 'filter[tag_slug]'] as $parameter) {
            $this->assertSame(
                [...$unknownFilter, 'source' => ['parameter' => $parameter]],
                $this->getJson('/api/admin/v1/news?'.$parameter.'=1')->assertUnprocessable()->json('errors.0'),
            );
        }
        $this->assertSame($unknownSort, $this->getJson('/api/admin/v1/news?sort=-created_at')->assertUnprocessable()->json());
    }

    #[Test]
    public function every_api_hidden_key_names_a_field_of_its_section_fieldspec_or_a_timestamp(): void
    {
        $this->actingAs($this->operator('su'), 'admin');
        $unknown = [];

        foreach (array_keys(config('eraCms.admin.list.section')) as $section) {
            $config = AdminSectionConfig::forSection((string) $section);
            if ($config === null || $config->apiHidden() === []) {
                continue;
            }

            $known = [...array_keys(getAdminModelFromString($config->modelName())->getFieldSpec()), 'created_at', 'updated_at'];
            foreach (array_diff($config->apiHidden(), $known) as $key) {
                $unknown[] = $section.'.'.$key;
            }
        }

        $this->assertSame([], $unknown, 'api_hidden keys the section fieldspec does not declare.');
    }

    private function fakeImageStorage(): void
    {
        Storage::fake('media');
        Storage::fake('images_cache');
        $this->app->usePublicPath(Storage::disk('media')->path(''));
        config(['eraCms.admin.path.assets' => '', 'eraCms.admin.path.img_repository' => 'images/']);
    }

    #[Test]
    public function the_website_page_size_setting_does_not_size_the_admin_api(): void
    {
        Setting::query()->create(['key' => 'api:per_page', 'value' => '3', 'description' => 'Items per page', 'domain' => 'api']);
        News::factory()->count(4)->create();
        $this->authenticate('admin');

        $this->getJson('/api/admin/v1/news')->assertOk()->assertJsonPath('meta.per_page', 10)->assertJsonCount(4, 'data');
        $this->getJson('/api/admin/v1/news?per_page=2')->assertOk()->assertJsonPath('meta.per_page', 2);
    }

    private function authenticate(string $role): AdminUser
    {
        $operator = $this->operator($role);
        $this->app['auth']->forgetGuards();
        $this->withToken($operator->createToken('Read')->plainTextToken);

        return $operator;
    }

    private function operator(string $role): AdminUser
    {
        $operator = AdminUser::factory()->create(['is_active' => 1]);
        $operator->roles()->attach(Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 10]));

        return $operator;
    }
}
