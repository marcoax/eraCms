<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Example;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The admin action buttons carry the section's configured query string parameters
 * across pages, so a filtered list survives an edit or a create.
 */
class AdminListQueryStringParametersTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function actions_carry_the_parameters_the_section_configures(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->assertSame(['title' => 'foo', 'is_active' => '1'], $this->createQuery('articles', '?title=foo&is_active=1&unlisted=x'));
    }

    #[Test]
    public function actions_and_the_return_link_carry_a_multi_column_ordering(): void
    {
        $article = Article::factory()->create();
        $this->actingAs($this->admin(), 'admin');
        $ordering = ['orderBy' => ['sort', 'title'], 'orderType' => ['desc', 'asc']];

        $this->assertSame($ordering, $this->createQuery('articles', '?'.http_build_query($ordering)));
        $this->get(route('admin_edit', ['section' => 'articles', 'id' => $article->id] + $ordering))->assertOk()
            ->assertSee('href="'.e(route('admin_list', ['section' => 'articles'] + $ordering)).'"', false);
    }

    #[Test]
    public function actions_carry_no_parameters_when_the_section_configures_none(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->assertSame([], $this->createQuery('widgets', '?title=foo'));
    }

    #[Test]
    public function a_route_without_a_section_renders_without_parameters(): void
    {
        $response = $this->actingAs($this->admin(), 'admin')
            ->get(admin_resolve_path().'?title=foo');

        $response->assertOk();
        foreach ($this->actionQueries($response->getContent(), '//nav//*[@href]') as $query) {
            $this->assertArrayNotHasKey('title', $query);
        }
    }

    #[Test]
    public function the_edit_page_returns_to_the_filtered_list_and_keeps_only_configured_query(): void
    {
        $article = Article::factory()->create();
        $this->actingAs($this->admin(), 'admin');
        $snapshot = $this->getJson(route('admin_list_data', ['section' => 'articles', 'title' => 'foo', 'is_active' => '1', 'unlisted' => 'x']))->assertOk();
        $create = collect($snapshot->json('data.actions'))->firstWhere('key', 'create');
        parse_str(parse_url($create['url'], PHP_URL_QUERY), $query);
        $this->assertSame(['title' => 'foo', 'is_active' => '1'], $query);

        $page = $this->get(route('admin_edit', ['section' => 'articles', 'id' => $article->id] + $query))->assertOk();
        $return = e(route('admin_list', ['section' => 'articles'] + $query));
        $this->assertSame(3, substr_count($page->getContent(), 'href="'.$return.'"'));
        $page->assertSee('data-url="'.e(route('admin_duplicate', ['section' => 'articles', 'id' => $article->id] + $query)).'"', false);
        $page->assertSee('href="'.e($create['url']).'"', false);
        $page->assertSee('action="'.e(route('admin_update', ['section' => 'articles', 'id' => $article->id])).'"', false);

        config(['eraCms.admin.option.path' => 'private-cms']);
        $this->assertSame(url('private-cms/list/articles').'?title=foo&is_active=1', ma_get_admin_section_url('/list', 'articles', admin_list_query_string_parameters()));
        $this->assertSame(url('private-cms/list/articles'), ma_get_admin_section_url('/list', 'articles'));
        $this->assertSame(url('private-cms/list/examples').'?title=foo&is_active=1', ma_get_admin_section_url('/list', 'examples', admin_list_query_string_parameters()));
    }

    #[Test]
    public function edit_links_save_and_delete_keep_only_the_authorized_search(): void
    {
        $article = Article::factory()->create();
        $this->actingAs($this->admin(), 'admin');
        config(['eraCms.admin.list.section.articles.field_searchable.is_active.roles' => ['admin']]);
        $id = ['section' => 'articles', 'id' => $article->id];
        $query = ['title' => 'Oak', 'orderBy' => 'id'];
        $list = route('admin_list', ['section' => 'articles'] + $query);
        $edit = route('admin_edit', $id + $query);
        $referer = route('admin_edit', $id + ['title' => 'Old', 'orderBy' => 'id', 'is_active' => '1']);
        $current = ['title' => 'Oak', 'is_active' => '0'];

        $this->get($edit.'&is_active=1')->assertOk()->assertSee('href="'.e($list).'"', false);
        $this->from($referer)->post(route('admin_update', $id + $current), ['title' => 'Oak changed', 'slug' => 'oak-changed'])
            ->assertRedirect($edit);
        $this->assertSame('Oak changed', $article->fresh()->title);
        $this->from($referer)->deleteJson(route('admin.api.delete', $id + $current))
            ->assertOk()->assertJsonPath('data.redirect', $list);
        $this->assertModelMissing($article);
    }

    #[Test]
    public function alias_row_actions_keep_their_section(): void
    {
        $example = Example::factory()->create();
        $article = Article::factory()->create();
        config(['eraCms.admin.list.section.custom_resources' => [
            'model' => 'Example', 'field' => ['id'], 'orderBy' => 'id',
            'actions' => ['edit' => 1, 'view' => 1, 'copy' => 1, 'delete' => 1],
        ]]);
        $this->actingAs($this->admin(), 'admin');
        $section = ['section' => 'custom_resources'];

        $actions = collect($this->getJson(route('admin_list_data', $section))->assertOk()->json('data.rows.0.actions'))->keyBy('key');

        foreach (['edit' => 'admin_edit', 'view' => 'admin_view', 'copy' => 'admin_duplicate', 'delete' => 'admin.api.delete'] as $key => $action) {
            $this->assertSame(route($action, $section + ['id' => $example->id]), $actions[$key]['url']);
        }
        $this->assertSame('POST', $actions['copy']['method']);
        $this->assertSame('DELETE', $actions['delete']['method']);
        $this->get(route('admin_edit', $section + ['id' => $example->id]))->assertOk()
            ->assertSee('href="'.e(route('admin_list', $section)).'"', false);
        $this->assertSame(route('admin_list', ['section' => 'examples']), ma_get_admin_section_url('/list', 'examples', admin_list_query_string_parameters()));
        $this->assertSame(route('admin_edit', ['section' => 'articles', 'id' => $article->id]), ma_get_admin_edit_url($article, admin_list_query_string_parameters()));
    }

    #[Test]
    public function articles_create_validation_retry_and_existing_record_saves_keep_the_search(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $query = ['title' => 'Oak', 'is_active' => '1'];
        $create = route('admin_create', ['section' => 'articles'] + $query);
        $this->get($create)->assertOk();
        $this->from($create)->post(route('admin_store', ['section' => 'articles']), [])
            ->assertRedirect($create)->assertSessionHasErrors('title');
        $article = Article::factory()->create();
        $edit = route('admin_edit', ['section' => 'articles', 'id' => $article->id] + $query);
        $this->get($edit)->assertOk()->assertSee('href="'.e(route('admin_list', ['section' => 'articles'] + $query)).'"', false);
        $this->from($edit)->post(route('admin_update', ['section' => 'articles', 'id' => $article->id]), ['title' => 'Oak changed', 'slug' => 'oak-changed'])
            ->assertRedirect($edit);
        $this->assertSame('Oak changed', $article->fresh()->title);
        $copy = $this->from($edit)->post(route('admin_duplicate', ['section' => 'articles', 'id' => $article->id] + $query));
        $duplicate = Article::query()->whereKeyNot($article->id)->sole();
        $copy->assertRedirect(route('admin_edit', ['section' => 'articles', 'id' => $duplicate->id] + $query));
    }

    /** @return array<string, string|list<string>> */
    private function createQuery(string $section, string $query): array
    {
        $actions = $this->getJson(route('admin_list_data', ['section' => $section]).$query)->assertOk()->json('data.actions');
        $create = collect($actions)->firstWhere('key', 'create');
        $this->assertNotNull($create, 'The section must offer a create action.');
        parse_str(parse_url($create['url'], PHP_URL_QUERY) ?? '', $parameters);

        return $parameters;
    }

    /** @return list<array<string, string>> */
    private function actionQueries(string $html, string $selector = '//div[contains(concat(" ", normalize-space(@class), " "), " action-bar ")]//a[@href]'): array
    {
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $links = (new \DOMXPath($document))->query($selector);
        $this->assertGreaterThan(0, $links->length, 'The intended actions must be present.');
        $queries = [];
        foreach ($links as $link) {
            parse_str(parse_url($link->getAttribute('href'), PHP_URL_QUERY) ?? '', $query);
            unset($query['format']);
            $queries[] = $query;
        }

        return $queries;
    }

    private function admin(): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 1]));

        return $adminUser;
    }
}
