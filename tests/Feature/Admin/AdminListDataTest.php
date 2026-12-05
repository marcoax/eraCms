<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\Dictionary\UnknownListFieldTypeException;
use App\eraCms\Tools\Media\ImageCacheKey;
use App\Models\Address;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Example;
use App\Models\HpSlider;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Casts\AsStringable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminListDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.admin.list.section.examples.roles' => ['su', 'admin', 'user']]);
    }

    #[Test]
    public function authorized_data_matches_known_filtered_ordered_rows_and_totals(): void
    {
        $this->actingAs($this->admin(), 'admin');
        foreach (['Beta report', 'Alpha report', 'Other'] as $title) {
            $article = Article::factory()->create(['sort' => 1]);
            foreach (['en', 'it'] as $locale) {
                $article->translateOrNew($locale)->title = $title;
                $article->translateOrNew($locale)->slug = str($title)->slug()->value();
            }
            $article->save();
        }
        $query = ['section' => 'articles', 'title' => 'report', 'orderBy' => 'title', 'orderType' => 'asc', 'per_page' => 5];
        $response = $this->getJson(route('admin_list_data', $query))->assertOk()
            ->assertJsonPath('status', 'OK')
            ->assertJsonPath('data.section.key', 'articles')
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.pagination.perPage', 5);

        $rows = $response->json('data.rows');
        $this->assertSame(['Alpha report', 'Beta report'], array_map(fn (array $row): mixed => collect($row['cells'])->firstWhere('column', 'title')['value'], $rows));
    }

    /** @param list<string> $expectedIds */
    #[Test]
    #[TestWith(['date', '05-01-2026', '07-01-2026', ['2', '3', '4']])]
    #[TestWith(['created_at', '05-01-2026', '07-01-2026', ['2', '3', '4']])]
    #[TestWith(['created_at', '07-01-2026', '07-01-2026', ['3', '4']])]
    #[TestWith(['created_at', '07-01-2026', '', ['3', '4']])]
    #[TestWith(['created_at', '', '07-01-2026', ['3', '4']])]
    #[TestWith(['created_at', '05-01-2026', '07-01-2026', ['3', '4'], 'from_date'])]
    #[TestWith(['created_at', '05-01-2026', '07-01-2026', ['2'], 'to_date'])]
    public function date_ranges_include_whole_boundary_days(string $column, string $from, string $to, array $expectedIds, ?string $restrictedBound = null): void
    {
        $this->actingAs($this->admin(), 'admin');
        foreach (['2026-01-04 23:59:59', '2026-01-05 00:00:00', '2026-01-07 00:00:00', '2026-01-07 23:59:59', '2026-01-08 00:00:00'] as $index => $date) {
            Example::factory()->create(['id' => $index + 1, $column => $date]);
        }
        config(['eraCms.admin.list.section.examples' => [
            'model' => 'Example', 'field' => ['id'], 'orderBy' => 'id', 'actions' => [],
            'field_searchable' => [
                'from_date' => ['type' => 'date_range', 'field' => $column, 'label' => 'data_from'],
                'to_date' => ['type' => 'date_range', 'field' => $column, 'label' => 'data_to'],
            ],
        ]]);
        if ($restrictedBound !== null) {
            config(['eraCms.admin.list.section.examples.field_searchable.'.$restrictedBound.'.roles' => ['su']]);
        }
        $query = ['section' => 'examples', 'from_date' => $from, 'to_date' => $to];

        $response = $this->getJson(route('admin_list_data', $query))->assertOk();

        $this->assertSame($expectedIds, array_column($response->json('data.rows'), 'id'));
    }

    /** @param list<int> $expectedIds */
    #[Test]
    #[TestWith([25, 1, 1, 25, 2, [20, 19, 18, 17, 16, 15, 14, 13, 12, 11, 30, 29, 28, 27, 26, 25, 24, 23, 22, 21, 10, 9, 8, 7, 6]])]
    #[TestWith([25, 2, 26, 30, 2, [5, 4, 3, 2, 1]])]
    #[TestWith([5, 1, 1, 5, 6, [20, 19, 18, 17, 16]])]
    #[TestWith([5, 2, 6, 10, 6, [15, 14, 13, 12, 11]])]
    #[TestWith([5, 3, 11, 15, 6, [30, 29, 28, 27, 26]])]
    #[TestWith([5, 4, 16, 20, 6, [25, 24, 23, 22, 21]])]
    #[TestWith([5, 5, 21, 25, 6, [10, 9, 8, 7, 6]])]
    #[TestWith([5, 6, 26, 30, 6, [5, 4, 3, 2, 1]])]
    public function thirty_examples_use_the_real_pilot_query_with_known_order_and_ranges(int $perPage, int $page, int $from, int $to, int $lastPage, array $expectedIds): void
    {
        $this->actingAs($this->admin(), 'admin');
        foreach (range(1, 30) as $number) {
            $group = ['Zulu', 'Alpha', 'Beta'][intdiv($number - 1, 10)];
            // The configured pilot joins article_translations.article_id to examples.id.
            $article = Article::factory()->create(['id' => $number, 'title' => $group, 'slug' => 'article-'.$number]);
            $example = Example::factory()->create([
                'id' => $number, 'title' => 'Example '.$number, 'slug' => 'example-'.$number, 'sort' => 31 - $number,
                'article_id' => $article->id, 'article_2_id' => $article->id,
            ]);
            foreach (['en', 'it'] as $locale) {
                $article->translateOrNew($locale)->title = $locale === 'en' ? $group : 'Ignored '.$number;
                $article->translateOrNew($locale)->slug = 'article-'.$number;
                $example->translateOrNew($locale)->title = 'Example '.$number;
                $example->translateOrNew($locale)->slug = 'example-'.$number;
            }
            $article->save();
            $example->save();
        }
        $query = ['section' => 'examples', 'per_page' => $perPage, 'page' => $page];
        $expectedIds = array_map('strval', $expectedIds);

        $response = $this->getJson(route('admin_list_data', $query))->assertOk()
            ->assertJsonPath('data.pagination.total', 30)
            ->assertJsonPath('data.pagination.perPage', $perPage)
            ->assertJsonPath('data.pagination.currentPage', $page)
            ->assertJsonPath('data.pagination.lastPage', $lastPage)
            ->assertJsonPath('data.pagination.from', $from)
            ->assertJsonPath('data.pagination.to', $to);
        $this->assertSame($expectedIds, array_column($response->json('data.rows'), 'id'));
    }

    #[Test]
    public function restricted_columns_search_fields_options_and_actions_never_cross_the_contract(): void
    {
        $this->actingAs($this->admin('user'), 'admin');
        $article = Article::factory()->create(['is_active' => 1, 'sort' => 0]);
        foreach (['en', 'it'] as $locale) {
            $article->translateOrNew($locale)->title = 'Visible article';
        }
        $article->save();
        config([
            'eraCms.admin.list.section.articles.field.secret' => ['type' => 'text', 'field' => 'domain', 'roles' => ['su']],
            'eraCms.admin.list.section.articles.field_searchable.is_active.roles' => ['su'],
            'eraCms.admin.list.section.articles.actions.delete' => ['roles' => ['su']],
            'eraCms.admin.list.section.articles.actions.copy' => ['roles' => ['su']],
        ]);

        $response = $this->getJson(route('admin_list_data', [
            'section' => 'articles', 'title' => 'Visible', 'is_active' => '0', 'orderBy' => 'id', 'sort' => '0',
        ]))->assertOk()
            ->assertJsonPath('data.search.activeCount', 2)
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.rows.0.id', (string) $article->id)
            ->assertJsonPath('data.selectable', false);

        $this->assertNotContains('secret', array_column($response->json('data.columns'), 'key'));
        $this->assertNotContains('is_active', array_column($response->json('data.search.fields'), 'key'));
        $this->assertSame(['edit'], array_column($response->json('data.rows.0.actions'), 'key'));
        parse_str(parse_url($response->json('data.rows.0.actions.0.url'), PHP_URL_QUERY) ?? '', $parameters);
        $this->assertSame(['title' => 'Visible', 'orderBy' => 'id'], $parameters);
        $this->assertStringNotContainsString('roles', $response->getContent());
        $this->assertStringNotContainsString('whereFilter', $response->getContent());
    }

    #[Test]
    public function the_list_page_mounts_the_vue_shell_with_the_applied_query(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $query = ['section' => 'articles', 'title' => 'Oak', 'page' => 2, 'per_page' => 5, 'orderBy' => 'title', 'orderType' => 'desc'];

        $this->get(route('admin_list', $query))
            ->assertOk()->assertViewIs('admin.list')
            ->assertSee('<admin-list-shell', false)
            ->assertSee('data-url="'.e(route('admin_list_data', $query)).'"', false)
            ->assertSee('admin-sidebar', false);
    }

    #[Test]
    public function the_list_mounts_the_section_modal_owner_beside_the_profile_standby(): void
    {
        $this->actingAs($this->admin(), 'admin');
        config(['eraCms.admin.list.section.custom_resources' => [
            'model' => 'Example', 'title' => 'Shared examples', 'roles' => ['admin'],
            'field' => ['id'], 'orderBy' => 'id', 'actions' => ['edit-modal' => 1, 'copy-modal' => 1],
        ]]);

        $response = $this->get(route('admin_list', ['section' => 'custom_resources']))->assertOk();

        preg_match_all('/<the-modal-view\b([^>]*)>/s', $response->getContent(), $modals);
        $this->assertCount(2, $modals[1]);
        $this->assertStringNotContainsString('standby', $modals[1][0]);
        $this->assertStringContainsString('name="profile"', $modals[1][1]);
        $this->assertStringContainsString('standby', $modals[1][1]);
        preg_match('/:modal-config="([^"]*)"/', $modals[1][0], $configuration);
        $modal = json_decode(html_entity_decode($configuration[1], ENT_QUOTES), true);
        $this->assertSame('Example', $modal['model']);
        $this->assertSame('custom_resources', $modal['section']);
        preg_match('/:config="([^"]*)"/', $modals[1][0], $fields);
        $form = json_decode(html_entity_decode($fields[1], ENT_QUOTES), true);
        $this->assertTrue($form['title']['translatable']);
        $this->assertStringNotContainsString('reload-page', $modals[1][0]);
        $this->assertStringContainsString(':on-saved="saved"', $modals[1][0]);
        $response->assertSee('<template #modal="{ saved }">', false);
    }

    #[Test]
    #[TestWith(['admin_list'])]
    #[TestWith(['admin_list_data'])]
    public function anonymous_requests_cannot_reach_the_list_surfaces(string $route): void
    {
        $this->get(route($route, ['section' => 'articles']))->assertRedirect(admin_resolve_route('/login'));
        $this->getJson(route($route, ['section' => 'articles']), ['X-Requested-With' => 'XMLHttpRequest'])->assertUnauthorized();
    }

    #[Test]
    #[TestWith(['admin_list'])]
    #[TestWith(['admin_list_data'])]
    public function denied_unknown_and_special_shop_sections_keep_existing_redirects(string $route): void
    {
        $this->actingAs($this->admin('user'), 'admin');
        config(['eraCms.admin.list.section.private_articles' => [
            ...config('eraCms.admin.list.section.articles'), 'roles' => ['su'],
        ], 'eraCms.admin.list.section.shop_alias' => ['model' => 'Shop', 'roles' => ['user']]]);

        foreach (['private_articles', 'unknown_section', 'shop_alias', 'adminusers'] as $section) {
            $this->get(route($route, ['section' => $section]))->assertRedirect(admin_resolve_path());
        }
    }

    #[Test]
    public function example_sections_keep_their_own_columns_actions_groups_and_lossless_ids(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $id = '9007199254740993';
        Example::factory()->create(['id' => $id, 'title' => 'Same record', 'sort' => 1, 'is_active' => 1]);
        $configuration = [
            'model' => 'Example', 'title' => 'Shared model', 'roles' => ['admin'],
            'field' => ['id', 'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'is_active' => ['type' => 'boolean', 'field' => 'is_active'],
                'readonly' => ['type' => 'readonly', 'field' => 'title'],
                'custom' => ['type' => 'custom', 'field' => 'title']],
            'group_by_separator_field' => 'sort', 'orderBy' => 'id',
            'actions' => ['edit' => 1, 'delete' => 1, 'create' => 1],
        ];
        config(['eraCms.admin.list.section.examples' => $configuration,
            'eraCms.admin.list.section.custom_resources' => [...$configuration, 'field' => ['id'], 'actions' => ['view' => 1]]]);

        $first = $this->getJson(route('admin_list_data', ['section' => 'examples']))->assertOk()
            ->assertJsonPath('data.rows.0.id', $id)
            ->assertJsonPath('data.rows.0.cells.0.value', $id)
            ->assertJsonPath('data.rows.0.cells.2.kind', 'standard')
            ->assertJsonPath('data.rows.0.cells.2.value', true)
            ->assertJsonPath('data.rows.0.cells.3.kind', 'blade')
            ->assertJsonPath('data.rows.0.cells.4.kind', 'blade')
            ->assertJsonPath('data.rows.0.group', '1')
            ->assertJsonPath('data.rows.0.opensGroup', true);
        $readonly = $first->json('data.rows.0.cells.3.html');
        $this->assertStringContainsString('copyable-input-component', $readonly);
        $this->assertStringContainsString('id="Example_title_'.$id.'"', $readonly);
        $this->assertStringContainsString(':readonly="true"', $readonly);
        $this->assertStringContainsString('data-list-value="Example_'.$id.'"', $readonly);
        $this->assertStringContainsString('data-list-name="title"', $readonly);
        $this->assertStringContainsString('input-text="Same record"', $readonly);
        $custom = $first->json('data.rows.0.cells.4.html');
        $this->assertStringContainsString('value : Same record', $custom);
        $this->assertStringContainsString('field :title', $custom);
        $this->assertStringContainsString('model :Example', $custom);
        $first->assertJsonPath('data.rows.0.actions.0.url', route('admin_edit', ['section' => 'examples', 'id' => $id]))
            ->assertJsonPath('data.rows.0.actions.1.url', route('admin.api.delete', ['section' => 'examples', 'id' => $id]))
            ->assertJsonPath('data.rows.0.actions.1.mutation.url', route('admin.api.delete', ['section' => 'examples', 'id' => $id]))
            ->assertJsonPath('data.rows.0.actions.1.mutation.method', 'DELETE')
            ->assertJsonPath('data.rows.0.actions.1.icon', 'trash')
            ->assertJsonPath('data.presentation.actionLabels', (bool) config('eraCms.admin.option.list.show-labels'))
            ->assertJsonPath('data.actions.0.url', route('admin_create', ['section' => 'examples']));
        $second = $this->getJson(route('admin_list_data', ['section' => 'custom_resources']))->assertOk()
            ->assertJsonPath('data.section.key', 'custom_resources')
            ->assertJsonPath('data.section.label', trans('admin.models.examples'))
            ->assertJsonPath('data.rows.0.actions.0.url', route('admin_view', ['section' => 'custom_resources', 'id' => $id]));
        $this->assertSame(['id'], array_column($second->json('data.columns'), 'key'));
        $this->getJson(route('admin_list_data', ['section' => 'examples', 'orderBy' => 'title']))
            ->assertOk()->assertJsonPath('data.rows.0.opensGroup', false);
    }

    #[Test]
    public function rows_name_their_record_and_carry_its_delete_confirmation(): void
    {
        $this->actingAs($this->admin(), 'admin');
        Example::factory()->create(['id' => 1, 'title' => 'First <em>example</em> &amp; more']);
        $configuration = ['model' => 'Example', 'field' => ['title' => ['type' => 'text', 'field' => 'title']], 'orderBy' => 'id', 'actions' => ['delete' => 1]];
        config(['eraCms.admin.list.section.examples' => $configuration]);

        $this->getJson(route('admin_list_data', ['section' => 'examples']))->assertOk()
            ->assertJsonPath('data.rows.0.label', 'First example & more')
            ->assertJsonPath('data.rows.0.deleteMessage', 'Delete «First example & more»?');

        config(['eraCms.admin.list.section.examples' => [...$configuration, 'field' => ['id'], 'deleteMessage' => 'Its blocks go too.']]);

        $this->getJson(route('admin_list_data', ['section' => 'examples']))->assertOk()
            ->assertJsonPath('data.rows.0.label', '#1')
            ->assertJsonPath('data.rows.0.deleteMessage', 'Its blocks go too.');
    }

    #[Test]
    #[TestWith(['admin', 1])]
    #[TestWith(['su', 2])]
    public function adminusers_rows_and_totals_exclude_super_users_only_for_non_super_users(string $role, int $total): void
    {
        $admin = $this->admin('admin');
        $su = $this->admin('su');
        $this->actingAs($role === 'su' ? $su : $admin, 'admin');

        $response = $this->getJson(route('admin_list_data', ['section' => 'adminusers']))->assertOk()
            ->assertJsonPath('data.pagination.total', $total);

        $this->assertCount($total, $response->json('data.rows'));
        $this->assertSame($role === 'su', in_array((string) $su->id, array_column($response->json('data.rows'), 'id'), true));
        $this->assertNotNull(collect($response->json('data.rows.0.cells'))->firstWhere('column', 'email')['edit']);
        $this->assertStringNotContainsString('password', $response->getContent());
        foreach ($response->json('data.rows') as $row) {
            $action = collect($row['actions'])->firstWhere('key', 'edit-modal');
            $this->assertSame(route('admin.crud.edit', ['model' => 'AdminUser', 'id' => $row['id'], 'section' => 'adminusers']), $action['url']);
            $this->assertSame('modal', $action['mode']);
            $this->assertSame('GET', $action['method']);
            $this->assertSame('Edit', $action['label']);
        }
        $create = collect($response->json('data.actions'))->firstWhere('key', 'create-modal');
        $this->assertSame(route('admin.crud.create', ['model' => 'AdminUser', 'section' => 'adminusers']), $create['url']);
        $this->assertSame('modal', $create['mode']);
        $this->assertSame('POST', $create['method']);
        $this->get(route('admin_list', ['section' => 'adminusers']))->assertOk();
    }

    #[Test]
    public function hpslider_modal_writes_are_reconciled_by_the_real_applied_query(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $query = ['section' => 'hpsliders', 'is_active' => '1', 'per_page' => 5];
        $snapshot = $this->getJson(route('admin_list_data', $query))->assertOk()->assertJsonPath('data.pagination.total', 0);
        $create = collect($snapshot->json('data.actions'))->firstWhere('key', 'create-modal');
        $saved = $this->postJson($create['url'], ['title' => 'New slider', 'sort' => 2, 'is_active' => 1])->assertOk();
        $id = $saved->json('data.id');
        $this->assertNotNull($id);
        $snapshot = $this->getJson(route('admin_list_data', $query))->assertOk()->assertJsonPath('data.pagination.total', 1);
        $this->assertSame([(string) $id], array_column($snapshot->json('data.rows'), 'id'));
        $copy = collect($snapshot->json('data.rows.0.actions'))->firstWhere('key', 'copy-modal');
        $duplicate = $this->postJson($copy['url'])->assertOk()->json('data');
        $this->assertArrayNotHasKey('id', $duplicate);
        $this->postJson($create['url'], [...$duplicate, 'sort' => 3])->assertOk();
        $this->assertSame(2, HpSlider::count());
        $this->postJson(route('admin.crud.update', ['model' => 'HpSlider', 'id' => $id, 'section' => 'hpsliders']), ['title' => 'Inactive', 'is_active' => 0])->assertOk();
        $snapshot = $this->getJson(route('admin_list_data', $query))->assertOk()->assertJsonPath('data.pagination.total', 1);
        $this->assertNotContains((string) $id, array_column($snapshot->json('data.rows'), 'id'));
        $this->assertSame(['create-modal'], array_column($snapshot->json('data.actions'), 'key'));
    }

    #[Test]
    public function copy_modal_targets_the_duplicate_route_in_the_current_section(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $example = Example::factory()->create();
        config(['eraCms.admin.list.section.examples' => [
            'model' => 'Example', 'field' => ['id'], 'orderBy' => 'id',
            'actions' => ['copy-modal' => 1],
        ]]);

        $response = $this->getJson(route('admin_list_data', ['section' => 'examples']))->assertOk();

        $action = collect($response->json('data.rows.0.actions'))->firstWhere('key', 'copy-modal');
        $this->assertSame(route('admin.crud.duplicate', ['model' => 'Example', 'id' => $example->id, 'section' => 'examples']), $action['url']);
        $this->assertSame('modal', $action['mode']);
        $this->assertSame('POST', $action['method']);
        $this->assertSame('Copy', $action['label']);
    }

    #[Test]
    #[TestWith(['adminusers'])]
    #[TestWith(['operators'])]
    public function admin_impersonation_posts_to_the_canonical_resource_from_any_section(string $section): void
    {
        $operator = $this->admin('su');
        $target = $this->admin('admin');
        $peer = $this->admin('su');
        $this->actingAs($operator, 'admin');
        config(['eraCms.admin.list.section.'.$section => [
            ...config('eraCms.admin.list.section.adminusers'),
            'list_query_string_parameters' => ['orderType'],
        ]]);

        $response = $this->getJson(route('admin_list_data', ['section' => $section, 'orderType' => 'asc']))->assertOk();

        $rows = collect($response->json('data.rows'))->keyBy('id');
        $this->assertCount(3, $rows);
        foreach ([$operator, $peer] as $forbidden) {
            $this->assertNotContains('impersonate', array_column($rows[$forbidden->id]['actions'], 'key'));
        }
        $action = collect($rows[$target->id]['actions'])->firstWhere('key', 'impersonate');
        $this->assertSame(route('impersonate_admin', ['id' => $target->id]), $action['url']);
        $this->assertSame('POST', $action['method']);
        $this->assertSame('link', $action['mode']);
    }

    #[Test]
    #[TestWith(['users'])]
    #[TestWith(['customers'])]
    public function user_impersonation_uses_the_fixed_resource_but_edit_keeps_the_section(string $section): void
    {
        $this->actingAs($this->admin('su'), 'admin');
        $user = User::factory()->create();
        config(['eraCms.admin.list.section.'.$section => [
            ...config('eraCms.admin.list.section.users'),
            'list_query_string_parameters' => ['orderType'],
        ]]);

        $response = $this->getJson(route('admin_list_data', ['section' => $section, 'orderType' => 'asc']))->assertOk();

        $actions = collect($response->json('data.rows.0.actions'))->keyBy('key');
        $this->assertSame(route('impersonate_user', ['id' => $user->id]), $actions['impersonate']['url']);
        $this->assertSame('POST', $actions['impersonate']['method']);
        $this->assertSame('link', $actions['impersonate']['mode']);
        $this->assertSame(route('admin_edit', ['section' => $section, 'id' => $user->id, 'orderType' => 'asc']), $actions['edit']['url']);
    }

    #[Test]
    #[TestWith(['adminusers'])]
    #[TestWith(['customers'])]
    public function active_impersonation_removes_the_action_from_every_row(string $section): void
    {
        $this->actingAs($this->admin('su'), 'admin');
        $this->admin('admin');
        $user = User::factory()->create();
        config(['eraCms.admin.list.section.customers' => config('eraCms.admin.list.section.users')]);
        $this->post(route('impersonate_user', ['id' => $user->id]))->assertRedirect();

        $response = $this->getJson(route('admin_list_data', ['section' => $section]))->assertOk();

        $this->assertNotEmpty($response->json('data.rows'));
        foreach ($response->json('data.rows') as $row) {
            $this->assertNotContains('impersonate', array_column($row['actions'], 'key'));
        }
    }

    #[Test]
    public function administrators_never_receive_impersonation_actions(): void
    {
        $this->actingAs($this->admin('admin'), 'admin');
        $this->admin('user');

        $response = $this->getJson(route('admin_list_data', ['section' => 'adminusers']))->assertOk();

        $this->assertCount(2, $response->json('data.rows'));
        foreach ($response->json('data.rows') as $row) {
            $this->assertNotContains('impersonate', array_column($row['actions'], 'key'));
        }
    }

    #[Test]
    #[TestWith(['orders'])]
    #[TestWith(['purchases'])]
    public function resend_notification_posts_to_orders_but_view_keeps_the_section(string $section): void
    {
        $this->actingAs($this->admin(), 'admin');
        $order = $this->order();
        config(['eraCms.admin.list.section.'.$section => [
            ...config('eraCms.admin.list.section.orders'),
            'list_query_string_parameters' => ['orderBy'],
        ]]);

        $response = $this->getJson(route('admin_list_data', ['section' => $section, 'orderBy' => 'created_at']))->assertOk();

        $actions = collect($response->json('data.rows.0.actions'))->keyBy('key');
        $this->assertSame(route('admin_order_resend_notification', ['section' => 'orders', 'id' => $order->id]), $actions['resend-notification']['url']);
        $this->assertSame('POST', $actions['resend-notification']['method']);
        $this->assertSame('link', $actions['resend-notification']['mode']);
        $this->assertSame(route('admin_view', ['section' => $section, 'id' => $order->id, 'orderBy' => 'created_at']), $actions['view']['url']);
    }

    #[Test]
    #[TestWith([null])]
    #[TestWith([true])]
    #[TestWith([false])]
    public function relation_boolean_offers_edit_only_when_the_related_record_exists(?bool $paid): void
    {
        $this->actingAs($this->admin(), 'admin');
        $order = $this->order();
        if ($paid !== null) {
            Payment::factory()->for($order)->create(['is_paid' => $paid]);
        }

        $response = $this->getJson(route('admin_list_data', ['section' => 'orders']))->assertOk();

        $cell = collect($response->json('data.rows.0.cells'))->firstWhere('column', 'paid');
        $this->assertSame($paid, $cell['value']);
        $this->assertSame($paid === null ? null : [
            'url' => route('admin.api.list_field', ['section' => 'orders', 'id' => $order->id]),
            'method' => 'PATCH', 'field' => 'is_paid',
        ], $cell['edit']);
    }

    #[Test]
    #[TestWith([0])]
    #[TestWith([1])]
    #[TestWith([25])]
    public function editable_relation_options_are_loaded_once_per_authorized_column_and_refreshed_each_request(int $orderCount): void
    {
        $this->actingAs($this->admin(), 'admin');
        $active = OrderStatus::factory()->create(['id' => 1, 'title' => 'Ready', 'sort' => 1, 'is_active' => true]);
        $inactive = OrderStatus::factory()->create(['title' => 'Archived', 'sort' => 2, 'is_active' => false]);
        for ($index = 0; $index < $orderCount; $index++) {
            $this->order();
        }
        $statusColumn = config('eraCms.admin.list.section.orders.field.status');
        config([
            'eraCms.admin.list.section.orders.field.status.filter' => ['is_active' => true],
            'eraCms.admin.list.section.orders.field.archived_status' => [...$statusColumn, 'label_empty' => 'Archived only', 'filter' => ['is_active' => false]],
            'eraCms.admin.list.section.orders.field.secret_status' => [...$statusColumn, 'roles' => ['su']],
        ]);
        $optionQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$optionQueries): void {
            if (str_contains($query->sql, 'from "order_status"') && str_contains($query->sql, 'order by "sort" asc')) {
                $optionQueries++;
            }
        });
        $url = route('admin_list_data', ['section' => 'orders', 'per_page' => 25]);

        $response = $this->getJson($url)->assertOk()->assertJsonCount($orderCount, 'data.rows');

        $this->assertSame($orderCount === 0 ? 0 : 2, $optionQueries, 'Relation option queries must depend on visible columns, not row count.');
        foreach ($response->json('data.rows') as $row) {
            $cells = collect($row['cells'])->keyBy('column');
            $this->assertSame((string) $active->id, $cells['status']['value']);
            $this->assertSame([
                ['value' => '', 'label' => 'Seleziona Stato'],
                ['value' => (string) $active->id, 'label' => 'Ready'],
            ], $cells['status']['options']);
            $this->assertSame([
                ['value' => '', 'label' => 'Archived only'],
                ['value' => (string) $inactive->id, 'label' => 'Archived'],
            ], $cells['archived_status']['options']);
            $this->assertFalse($cells->has('secret_status'));
        }

        $added = OrderStatus::factory()->create(['title' => 'Shipped', 'sort' => 3, 'is_active' => true]);
        $optionQueries = 0;
        $refreshed = $this->getJson($url)->assertOk();

        $this->assertSame($orderCount === 0 ? 0 : 2, $optionQueries);
        foreach ($refreshed->json('data.rows') as $row) {
            $status = collect($row['cells'])->firstWhere('column', 'status');
            $this->assertSame([
                ['value' => '', 'label' => 'Seleziona Stato'],
                ['value' => (string) $active->id, 'label' => 'Ready'],
                ['value' => (string) $added->id, 'label' => 'Shipped'],
            ], $status['options']);
        }
    }

    #[Test]
    #[TestWith([false, true, 'mi'])]
    #[TestWith([true, false, 'mdi'])]
    public function boolean_presentation_projects_installer_toggles_and_the_admin_icon_set(bool $icons, bool $labels, string $iconSet): void
    {
        $this->actingAs($this->admin(), 'admin');
        config(['eraCms.admin.option.list.show-bool-icons' => $icons,
            'eraCms.admin.option.list.show-bool-labels' => $labels,
            'eraCms.admin.option.icons' => $iconSet]);

        $this->getJson(route('admin_list_data', ['section' => 'articles']))->assertOk()
            ->assertJsonPath('data.presentation.booleanIcons', $icons)
            ->assertJsonPath('data.presentation.booleanLabels', $labels)
            ->assertJsonPath('data.presentation.iconSet', $iconSet);
    }

    #[Test]
    public function locale_cell_projects_the_configured_flag_asset_url_and_original_value(): void
    {
        $this->actingAs($this->admin(), 'admin');
        Example::factory()->create(['title' => 'it']);
        config(['eraCms.admin.path.assets' => 'client-assets/', 'eraCms.admin.list.section.examples' => [
            'model' => 'Example', 'field' => ['locale' => ['type' => 'locale', 'field' => 'title']], 'orderBy' => 'id',
        ]]);

        $this->getJson(route('admin_list_data', ['section' => 'examples']))->assertOk()
            ->assertJsonPath('data.rows.0.cells.0.value', 'it')
            ->assertJsonPath('data.rows.0.cells.0.url', url('/client-assets/website/images/flags/it.png'));
    }

    #[Test]
    public function standard_cells_keep_their_formats_translations_captions_and_edit_metadata(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $article = Article::factory()->create();
        $article->translateOrNew('en')->title = 'Oak stool';
        $article->save();
        Example::factory()->create([
            'id' => 51, 'en' => ['title' => 'English title'], 'it' => ['title' => 'Titolo italiano'],
            'article_id' => $article->id, 'created_at' => '2026-01-15 12:00:00', 'date' => null, 'sort' => 7, 'color' => '#ff0000',
        ]);
        Example::factory()->create(['id' => 52, 'it' => ['title' => 'Secondo'], 'article_id' => null, 'created_at' => '2026-01-16 08:00:00', 'date' => '2026-02-03 10:00:00']);
        config(['eraCms.admin.list.section.examples' => [
            'model' => 'Example', 'orderBy' => 'id', 'actions' => [],
            'field' => [
                'title' => ['type' => 'text', 'field' => 'title'],
                'title_it' => ['type' => 'text', 'field' => 'title', 'locale' => 'it'],
                'created' => ['type' => 'date', 'field' => 'created_at'],
                'day' => ['type' => 'date', 'field' => 'date', 'format' => 'Y-m-d'],
                'article' => ['type' => 'relation', 'relation' => 'article', 'field' => 'title'],
                'sort' => ['type' => 'editable', 'field' => 'sort'],
                'color' => ['type' => 'color', 'field' => 'color'],
            ],
        ]]);

        $response = $this->getJson(route('admin_list_data', ['section' => 'examples']))->assertOk();

        $first = collect($response->json('data.rows.0.cells'))->keyBy('column');
        $this->assertSame([
            'title' => 'English title', 'title_it' => 'Titolo italiano', 'created' => '15/01/2026', 'day' => null,
            'article' => 'Oak stool', 'sort' => '7', 'color' => '#ff0000',
        ], $first->map(fn (array $cell): mixed => $cell['value'])->all());
        $this->assertSame(['url' => route('admin.api.list_field', ['section' => 'examples', 'id' => 51]), 'method' => 'PATCH', 'field' => 'sort'], $first['sort']['edit']);
        $this->assertNull($first['color']['edit']);
        $second = collect($response->json('data.rows.1.cells'))->keyBy('column');
        $this->assertSame('16/01/2026', $second['created']['value']);
        $this->assertSame('2026-02-03', $second['day']['value']);
        $this->assertNull($second['article']['value']);
    }

    #[Test]
    public function multiple_relation_cells_list_every_related_caption_in_relation_order(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $parent = Article::factory()->create(['id' => 71, 'parent_id' => 0]);
        foreach (['Beta child', 'Alpha child'] as $index => $title) {
            $child = Article::factory()->create(['id' => 72 + $index, 'parent_id' => $parent->id]);
            $child->translateOrNew('en')->title = $title;
            $child->save();
        }
        config(['eraCms.admin.list.section.custom_resources' => [
            'model' => 'Article', 'orderBy' => 'id', 'actions' => [],
            'field' => ['children' => ['type' => 'relation', 'relation' => 'children', 'field' => 'title', 'multiple' => true]],
        ]]);

        $response = $this->getJson(route('admin_list_data', ['section' => 'custom_resources']))->assertOk();

        $this->assertSame(['71', '72', '73'], array_column($response->json('data.rows'), 'id'));
        $this->assertSame(['Beta child', 'Alpha child'], $response->json('data.rows.0.cells.0.value'));
        $this->assertSame([], $response->json('data.rows.1.cells.0.value'));
    }

    #[Test]
    #[TestWith(['<Draft>'])]
    #[TestWith(['R&D &lt;Draft&gt; "quoted"'])]
    public function multiple_relation_titles_preserve_literal_captions_in_record_labels_and_delete_messages(string $caption): void
    {
        $this->actingAs($this->admin(), 'admin');
        $parent = Article::factory()->create(['id' => 71, 'parent_id' => 0]);
        $child = Article::factory()->create(['parent_id' => $parent->id]);
        $child->translateOrNew('en')->title = $caption;
        $child->save();
        config(['eraCms.admin.list.section.custom_resources' => [
            'model' => 'Article', 'orderBy' => 'id', 'actions' => ['delete' => 1],
            'field' => ['children' => [
                'type' => 'relation', 'relation' => 'children', 'field' => 'title', 'multiple' => true, 'mobile' => 'title',
            ]],
        ]]);

        $this->getJson(route('admin_list_data', ['section' => 'custom_resources']))->assertOk()
            ->assertJsonPath('data.rows.0.cells.0.value', [$caption])
            ->assertJsonPath('data.rows.0.label', $caption)
            ->assertJsonPath('data.rows.0.deleteMessage', 'Delete «'.$caption.'»?');
    }

    #[Test]
    public function multiple_relation_titles_name_the_record_by_string_like_captions(): void
    {
        $this->actingAs($this->admin(), 'admin');
        Article::retrieved(fn (Article $article): Article => $article->mergeCasts(['domain' => AsStringable::class]));
        $parent = Article::factory()->create(['id' => 71, 'parent_id' => 0]);
        Article::factory()->create(['parent_id' => $parent->id, 'domain' => 'Workshop']);
        config(['eraCms.admin.list.section.custom_resources' => [
            'model' => 'Article', 'orderBy' => 'id', 'actions' => ['delete' => 1],
            'field' => ['children' => [
                'type' => 'relation', 'relation' => 'children', 'field' => 'domain', 'multiple' => true, 'mobile' => 'title',
            ]],
        ]]);

        $this->getJson(route('admin_list_data', ['section' => 'custom_resources']))->assertOk()
            ->assertJsonPath('data.rows.0.label', 'Workshop')
            ->assertJsonPath('data.rows.0.deleteMessage', 'Delete «Workshop»?');
    }

    #[Test]
    public function an_editable_relation_title_names_the_record_by_its_selected_caption(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $article = Article::factory()->create();
        $article->translateOrNew('en')->title = 'Oak stool';
        $article->save();
        Example::factory()->create(['id' => 61, 'article_id' => $article->id]);
        Example::factory()->create(['id' => 62, 'article_id' => null]);
        config(['eraCms.admin.list.section.examples' => [
            'model' => 'Example', 'orderBy' => 'id', 'actions' => ['delete' => 1],
            'field' => ['article_id' => [
                'type' => 'relation', 'relation' => 'article', 'model' => 'Article', 'foreign_key' => 'id', 'label_key' => 'title',
                'order_field' => 'id', 'label_empty' => 'No article', 'field' => 'article_id', 'editable' => true, 'mobile' => 'title',
            ]],
        ]]);

        $this->getJson(route('admin_list_data', ['section' => 'examples']))->assertOk()
            ->assertJsonPath('data.rows.0.cells.0.value', (string) $article->id)
            ->assertJsonPath('data.rows.0.label', 'Oak stool')
            ->assertJsonPath('data.rows.0.deleteMessage', 'Delete «Oak stool»?')
            ->assertJsonPath('data.rows.1.cells.0.value', null)
            ->assertJsonPath('data.rows.1.label', 'No article');
    }

    #[Test]
    public function an_unknown_column_type_fails_instead_of_degrading(): void
    {
        $this->actingAs($this->admin(), 'admin');
        Example::factory()->create();
        config(['eraCms.admin.list.section.examples' => [
            'model' => 'Example', 'orderBy' => 'id', 'actions' => [],
            'field' => ['title' => ['type' => 'unknown_column_type', 'field' => 'title']],
        ]]);
        $this->withoutExceptionHandling();

        $this->expectException(UnknownListFieldTypeException::class);

        $this->getJson(route('admin_list_data', ['section' => 'examples']));
    }

    #[Test]
    #[TestWith(['selectize', true])]
    #[TestWith(['', false])]
    public function authorized_search_metadata_restores_relation_suggest_and_static_options(string $cssClass, bool $enhanced): void
    {
        $this->actingAs($this->admin(), 'admin');
        $article = Article::factory()->create();
        $article->translateOrNew('en')->title = 'Oak stool';
        $article->save();
        Example::factory()->create(['title' => 'Example', 'article_id' => $article->id, 'article_2_id' => $article->id]);
        config(['eraCms.admin.list.section.examples.field_searchable.is_active' => [
            'type' => 'select', 'label' => 'is_active', 'field' => 'is_active', 'select_data' => [1 => 'btn_yes', 0 => 'btn_no'],
        ], 'eraCms.admin.list.section.examples.field_searchable.color' => ['type' => 'null_check', 'label' => 'color'],
            'eraCms.admin.list.section.examples.field_searchable.article_id.cssClass' => $cssClass]);

        $response = $this->getJson(route('admin_list_data', ['section' => 'examples', 'article_id' => (string) $article->id, 'article_2_id' => (string) $article->id]))->assertOk()
            ->assertJsonPath('data.pagination.total', 1)->assertJsonPath('data.search.activeCount', 2);
        $fields = collect($response->json('data.search.fields'))->keyBy('key');
        $option = ['value' => (string) $article->id, 'label' => 'Oak stool'];
        $this->assertSame([$option], $fields['article_id']['options']);
        $this->assertSame([$option], $fields['article_2_id']['options']);
        $this->assertSame((string) $article->id, $fields['article_2_id']['value']);
        $this->assertSame($enhanced, $fields['article_id']['enhanced']);
        $this->assertSame(true, $fields['article_2_id']['enhanced']);
        $this->assertSame(false, $fields['is_active']['enhanced']);
        $this->assertSame(false, $fields['color']['enhanced']);
        $this->assertSame(trans('admin.label.article'), $fields['article_id']['placeholder']);
        $this->assertSame('Color', $fields['color']['placeholder']);
        $this->assertSame([['value' => '1', 'label' => 'Yes'], ['value' => '0', 'label' => 'No']], $fields['is_active']['options']);
        $this->assertSame([['value' => 'filled', 'label' => 'Filled'], ['value' => 'empty', 'label' => 'Empty']], $fields['color']['options']);
        $this->assertStringNotContainsString('searchFields', $response->getContent());
        $this->assertSame('Oak stool', collect($response->json('data.rows.0.cells'))->firstWhere('column', 'article')['value']);
        $this->assertNotNull(collect($response->json('data.rows.0.cells'))->firstWhere('column', 'sort')['edit']);
    }

    #[Test]
    public function a_null_check_filter_labels_its_options_from_its_configured_options(): void
    {
        $this->actingAs($this->admin(), 'admin');
        config(['eraCms.admin.list.section.examples.field_searchable.color' => [
            'type' => 'null_check', 'label' => 'notification_email', 'options' => ['filled' => 'notification_sent', 'empty' => 'notification_not_sent'],
        ]]);

        $color = collect($this->getJson(route('admin_list_data', ['section' => 'examples']))->assertOk()
            ->json('data.search.fields'))->firstWhere('key', 'color');

        $this->assertSame('Notification email', $color['placeholder']);
        $this->assertSame([['value' => 'filled', 'label' => 'Sent'], ['value' => 'empty', 'label' => 'Not sent']], $color['options']);
    }

    #[Test]
    public function the_article_parent_filter_offers_every_article_with_children_at_any_depth(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $root = Article::factory()->create(['parent_id' => null]);
        Article::factory()->create(['parent_id' => 0]);
        $nested = Article::factory()->create(['parent_id' => $root->id]);
        Article::factory()->create(['parent_id' => $nested->id]);

        $options = collect($this->getJson(route('admin_list_data', ['section' => 'articles']))->assertOk()
            ->json('data.search.fields'))->firstWhere('key', 'parent_id')['options'];

        $this->assertEqualsCanonicalizing([(string) $root->id, (string) $nested->id], array_column($options, 'value'));
    }

    #[Test]
    public function a_suggest_filter_restores_only_an_existing_record_matching_its_configured_filter(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $parent = Article::factory()->create(['parent_id' => 0]);
        $child = Article::factory()->create(['parent_id' => $parent->id]);
        config(['eraCms.admin.list.section.examples.field_searchable.article_2_id.filter' => ['parent_id' => 0]]);
        $options = fn (string $id): array => collect($this->getJson(route('admin_list_data', ['section' => 'examples', 'article_2_id' => $id]))->assertOk()
            ->json('data.search.fields'))->firstWhere('key', 'article_2_id')['options'];

        $this->assertSame([(string) $parent->id], array_column($options((string) $parent->id), 'value'));
        $this->assertSame([], $options((string) $child->id));
        $this->assertSame([], $options('999'));
    }

    #[Test]
    public function numbered_pagination_and_custom_header_keep_their_explicit_contract(): void
    {
        $this->actingAs($this->admin(), 'admin');
        View::addNamespace('cleanup', base_path('tests/Fixtures/Admin'));
        config(['eraCms.admin.list.section.custom_resources' => [
            'model' => 'Example', 'title' => 'Custom', 'field' => ['id', 'title'],
            'orderBy' => 'id', 'list_custom_header' => 'cleanup::cleanup-header',
        ]]);
        $records = Example::factory()->count(6)->create();

        $response = $this->getJson(route('admin_list_data', ['section' => 'custom_resources', 'per_page' => 5, 'page' => 2]))->assertOk()
            ->assertJsonPath('data.pagination.total', 6)->assertJsonPath('data.pagination.currentPage', 2)
            ->assertJsonPath('data.pagination.lastPage', 2)->assertJsonPath('data.pagination.from', 6)
            ->assertJsonPath('data.pagination.to', 6)
            ->assertJsonPath('data.rows.0.id', (string) $records[5]->id)
            ->assertJsonPath('data.extensions.header.kind', 'blade');
        $this->assertStringContainsString('Configured cleanup header', $response->json('data.extensions.header.html'));
    }

    #[Test]
    public function empty_discount_results_keep_the_conventional_blade_header_and_authorized_setting_urls(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $enabled = Setting::factory()->create(['key' => 'newsletter_add_welcome_coupon', 'value' => 1]);
        $amount = Setting::factory()->create(['key' => 'newsletter_coupon_discount_amount', 'value' => 10, 'description' => 'Welcome discount amount']);

        $response = $this->getJson(route('admin_list_data', ['section' => 'discounts']))->assertOk()
            ->assertJsonPath('data.rows', [])
            ->assertJsonPath('data.pagination.total', 0)
            ->assertJsonPath('data.extensions.header.kind', 'blade');

        $header = $response->json('data.extensions.header.html');
        $this->assertStringContainsString('Welcome coupon for newsletters subscriber', $header);
        $this->assertStringContainsString('Welcome discount amount', $header);
        $this->assertStringContainsString('data-list-boolean="Setting_'.$enabled->id.'"', $header);
        $this->assertStringContainsString('data-list-value="Setting_'.$amount->id.'"', $header);
        foreach ([$enabled, $amount] as $setting) {
            $this->assertStringContainsString('data-url="'.route('admin.api.list_field', ['section' => 'settings', 'id' => $setting->id]).'"', $header);
        }
    }

    #[Test]
    #[TestWith(['orderBy', 'secret_column'])]
    #[TestWith(['orderBy', [['title']]])]
    #[TestWith(['orderBy', ['title', 'secret_column']])]
    #[TestWith(['orderType', 'desc, (select 1)'])]
    public function invalid_list_order_returns_422_validation_errors(string $key, string|array $value): void
    {
        $this->actingAs($this->admin('user'), 'admin');

        $this->getJson(route('admin_list_data', ['section' => 'articles', $key => $value]))
            ->assertUnprocessable()->assertJsonValidationErrors($key);
    }

    #[Test]
    public function relation_images_and_uploads_project_links_and_empty_values_without_actions(): void
    {
        $this->actingAs($this->admin(), 'admin');
        Storage::fake('images_cache');
        $article = Article::factory()->create(['image' => 'cover.png']);
        Example::factory()->create(['id' => 41, 'article_id' => $article->id, 'title' => 'report.pdf', 'image' => 'own.png']);
        Example::factory()->create(['id' => 42, 'article_id' => null, 'title' => '', 'image' => null]);
        config(['eraCms.admin.path.user_upload' => 'test-docs/', 'eraCms.admin.list.section.examples' => [
            'model' => 'Example', 'orderBy' => 'id', 'actions' => [],
            'field' => [
                'cover' => ['type' => 'relation_image', 'relation' => 'article', 'field' => 'image'],
                'document' => ['type' => 'upload', 'field' => 'title'],
                'own' => ['type' => 'image', 'field' => 'image'],
            ],
        ]]);

        $response = $this->getJson(route('admin_list_data', ['section' => 'examples']))->assertOk()
            ->assertJsonPath('data.rows.0.id', '41')
            ->assertJsonPath('data.rows.0.cells.2.value', 'own.png')
            ->assertJsonPath('data.rows.0.cells.2.url', url('/media/images/examples/own.png'))
            ->assertJsonPath('data.rows.1.cells.2.value', null)
            ->assertJsonPath('data.rows.1.cells.2.url', null)
            ->assertJsonPath('data.rows.0.cells.0.value', 'cover.png')
            ->assertJsonPath('data.rows.0.cells.1.value', 'report.pdf')
            ->assertJsonPath('data.rows.0.cells.1.url', url('/test-docs/report.pdf'))
            ->assertJsonPath('data.rows.0.actions', [])
            ->assertJsonPath('data.rows.1.cells.0.value', '')
            ->assertJsonPath('data.rows.1.cells.0.url', null)
            ->assertJsonPath('data.rows.1.cells.0.thumbnail', null)
            ->assertJsonPath('data.rows.1.cells.1.url', null)
            ->assertJsonPath('data.selectable', false);
        $this->assertSame(url('/media/images/examples/cover.png'), $response->json('data.rows.0.cells.0.url'));
        $this->assertStringContainsString('/examples/'.ImageCacheKey::variantPrefix('cover.png').'v2_100_100_', $response->json('data.rows.0.cells.0.thumbnail'));
    }

    #[Test]
    public function row_groups_open_for_each_run_and_again_at_page_boundaries_but_not_with_explicit_order(): void
    {
        $this->actingAs($this->admin(), 'admin');
        foreach ([1, 1, 2, 2, 2, 2, 3] as $index => $group) {
            Example::factory()->create(['id' => $index + 1, 'sort' => $group]);
        }
        config(['eraCms.admin.list.section.examples' => [
            'model' => 'Example', 'field' => ['id' => ['type' => 'integer', 'field' => 'id', 'orderable' => true]], 'orderBy' => 'id', 'actions' => [],
            'group_by_separator_field' => 'sort',
        ]]);

        $first = $this->getJson(route('admin_list_data', ['section' => 'examples', 'per_page' => 5]))->assertOk();
        $this->assertSame(['1', '1', '2', '2', '2'], array_column($first->json('data.rows'), 'group'));
        $this->assertSame([true, false, true, false, false], array_column($first->json('data.rows'), 'opensGroup'));
        $next = $this->getJson(route('admin_list_data', ['section' => 'examples', 'per_page' => 5, 'page' => 2]))->assertOk();
        $this->assertSame(['6', '7'], array_column($next->json('data.rows'), 'id'));
        $this->assertSame(['2', '3'], array_column($next->json('data.rows'), 'group'));
        $this->assertSame([true, true], array_column($next->json('data.rows'), 'opensGroup'));
        $ordered = $this->getJson(route('admin_list_data', ['section' => 'examples', 'orderBy' => 'id', 'orderType' => 'desc']))->assertOk();
        $this->assertSame(['7', '6', '5', '4', '3', '2', '1'], array_column($ordered->json('data.rows'), 'id'));
        $this->assertSame([false, false, false, false, false, false, false], array_column($ordered->json('data.rows'), 'opensGroup'));
        $this->assertSame(['id'], array_column($ordered->json('data.columns'), 'key'));
    }

    #[Test]
    public function extra_date_and_integer_search_metadata_matches_the_real_query(): void
    {
        $this->actingAs($this->admin(), 'admin');
        Example::factory()->create(['id' => 41, 'sort' => 7, 'date' => '2026-01-02']);
        Example::factory()->create(['id' => 42, 'sort' => 17, 'date' => '2026-01-02']);
        Example::factory()->create(['id' => 43, 'sort' => 7, 'date' => '2026-01-03']);
        config(['eraCms.admin.list.section.examples' => [
            'model' => 'Example', 'field' => ['id'], 'orderBy' => 'id',
            'field_searchable' => [
                'sort' => ['type' => 'integer', 'field' => 'sort', 'label' => 'sort'],
                'date' => ['type' => 'date', 'field' => 'date', 'label' => 'date'],
            ],
        ]]);

        $response = $this->getJson(route('admin_list_data', ['section' => 'examples', 'sort' => '7', 'date' => '2026-01-02']))->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.rows.0.id', '41')
            ->assertJsonPath('data.search.activeCount', 2);
        $fields = collect($response->json('data.search.fields'))->keyBy('key');
        $this->assertSame('integer', $fields['sort']['type']);
        $this->assertSame('7', $fields['sort']['value']);
        $this->assertSame('date', $fields['date']['type']);
        $this->assertSame('2026-01-02', $fields['date']['value']);
    }

    private function order(): Order
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->for(Country::factory())->create();

        return Order::factory()->for($user)->create([
            'cart_id' => Cart::factory()->for($user)->create()->id,
            'billing_address_id' => $address->id,
            'shipping_address_id' => $address->id,
        ]);
    }

    private function admin(string $role = 'admin'): AdminUser
    {
        $admin = AdminUser::factory()->create(['locale' => 'en']);
        $admin->roles()->attach(Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 10]));

        return $admin;
    }
}
