<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\AdminList;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The admin list sorts only on the columns its section declares orderable; the
 * request names the alias and never the expression the server puts in the query.
 */
class AdminListSortingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.admin.list.section.examples.roles' => ['su', 'admin', 'user']]);
    }

    /**
     * @return array<string, array{array<string, string>, list<string>}>
     */
    public static function validSortProvider(): array
    {
        return [
            'translated alias ascending' => [['orderBy' => 'title', 'orderType' => 'asc'], ['Alpha report', 'Beta report', 'Gamma report']],
            'translated alias descending' => [['orderBy' => 'title', 'orderType' => 'desc'], ['Gamma report', 'Beta report', 'Alpha report']],
            'multi-column default' => [[], ['Gamma report', 'Alpha report', 'Beta report']],
        ];
    }

    /**
     * @param  array<string, string>  $query
     * @param  list<string>  $expectedTitles
     */
    #[Test]
    #[DataProvider('validSortProvider')]
    public function the_list_returns_articles_in_the_configured_order(array $query, array $expectedTitles): void
    {
        $this->createArticle('Beta report', 2);
        $this->createArticle('Alpha report', 2);
        $this->createArticle('Gamma report', 1);

        $response = $this->actingAs($this->admin(), 'admin')
            ->getJson(route('admin_list_data', ['section' => 'articles'] + $query));

        $response->assertOk();
        $this->assertSame($expectedTitles, $this->titles($response->json('data.rows')));
    }

    #[Test]
    public function a_multi_column_sort_orders_the_list_by_each_alias_in_priority_order_and_ranks_the_header(): void
    {
        $this->createArticle('Beta report', 2);
        $this->createArticle('Alpha report', 2);
        $this->createArticle('Gamma report', 1);

        $response = $this->actingAs($this->admin(), 'admin')
            ->getJson(route('admin_list_data', ['section' => 'articles']).'?orderBy[]=sort&orderType[]=desc&orderBy[]=title&orderType[]=asc');

        $response->assertOk();
        $this->assertSame(['Alpha report', 'Beta report', 'Gamma report'], $this->titles($response->json('data.rows')));
        $this->assertSame([
            'sort' => ['desc', 1], 'title' => ['asc', 2], 'created_at' => [null, null],
        ], $this->headerSorts($response->json('data.columns'), ['sort', 'title', 'created_at']));
    }

    #[Test]
    public function the_scalar_form_ranks_its_only_column_first(): void
    {
        $response = $this->actingAs($this->admin(), 'admin')
            ->getJson(route('admin_list_data', ['section' => 'articles', 'orderBy' => 'title', 'orderType' => 'DESC']));

        $response->assertOk();
        $this->assertSame(['title' => ['desc', 1], 'sort' => [null, null]], $this->headerSorts($response->json('data.columns'), ['title', 'sort']));
    }

    #[Test]
    public function a_sort_list_keeps_its_first_three_distinct_aliases(): void
    {
        $query = http_build_query(['orderBy' => ['sort', 'title', 'sort', 'is_active', 'created_at'], 'orderType' => ['asc', 'desc', 'desc', 'asc', 'asc']]);

        $response = $this->actingAs($this->admin(), 'admin')
            ->getJson(route('admin_list_data', ['section' => 'articles']).'?'.$query);

        $response->assertOk();
        $this->assertSame([
            'sort' => ['asc', 1], 'title' => ['desc', 2], 'is_active' => ['asc', 3], 'created_at' => [null, null],
        ], $this->headerSorts($response->json('data.columns'), ['sort', 'title', 'is_active', 'created_at']));
    }

    #[Test]
    public function aliases_on_the_same_translated_column_sort_the_list_once_by_the_first(): void
    {
        $response = $this->actingAs($this->admin(), 'admin')
            ->getJson(route('admin_list_data', ['section' => 'examples']).'?orderBy[]=title&orderType[]=asc&orderBy[]=readonly&orderType[]=desc');

        $response->assertOk();
        $this->assertSame(['title' => ['asc', 1], 'readonly' => [null, null]], $this->headerSorts($response->json('data.columns'), ['title', 'readonly']));
    }

    #[Test]
    public function the_configured_default_marks_no_header_as_sorted(): void
    {
        $response = $this->actingAs($this->admin(), 'admin')
            ->getJson(route('admin_list_data', ['section' => 'articles']));

        $response->assertOk();
        $this->assertSame(['sort' => [null, null], 'title' => [null, null]], $this->headerSorts($response->json('data.columns'), ['sort', 'title']));
    }

    #[Test]
    public function a_column_the_admin_user_may_not_see_is_not_sortable_either(): void
    {
        $response = $this->actingAs($this->admin('user', 3), 'admin')
            ->getJson(route('admin_list_data', ['section' => 'examples']).'?orderBy=article_2&orderType=asc');

        $response->assertJsonValidationErrors('orderBy');
    }

    #[Test]
    public function the_header_offers_no_sort_link_for_a_column_the_admin_user_may_not_see(): void
    {
        $this->actingAs($this->admin('user', 3), 'admin');
        $list = new AdminList(AdminSectionConfig::forSection('examples'));

        $this->assertFalse($list->isOrderable('article_2'), 'A role-restricted column must not be offered as sortable.');
        $this->assertTrue($list->isOrderable('title'), 'An unrestricted orderable column stays sortable.');
    }

    #[Test]
    public function the_row_group_field_is_not_orderable_even_when_the_section_declares_it(): void
    {
        config([
            'eraCms.admin.list.section.articles.group_by_separator_field' => 'domain',
            'eraCms.admin.list.section.articles.field.domain_marker' => [
                'type' => 'group_by_separator', 'field' => 'domain', 'orderable' => true,
            ],
        ]);
        $this->actingAs($this->admin(), 'admin');

        $list = new AdminList(AdminSectionConfig::forSection('articles'));
        $response = $this->getJson(route('admin_list_data', ['section' => 'articles']).'?orderBy=domain_marker&orderType=asc');

        $this->assertFalse($list->isOrderable('domain_marker'), 'The Row Group field names the grouping, it is not a sortable column.');
        $response->assertJsonValidationErrors('orderBy');
    }

    /**
     * @return array<string, array{string, string|list<mixed>}>
     */
    public static function rejectedSortProvider(): array
    {
        return [
            'unknown column' => ['orderBy', 'secret_column'],
            'raw order field' => ['orderBy', 'article_translations.title'],
            'sql injection' => ['orderBy', 'id) union select 1 --'],
            'unknown direction' => ['orderType', 'sideways'],
            'direction injection' => ['orderType', 'asc, (select 1)'],
            'nested column' => ['orderBy', [['created_at']]],
            'nested direction' => ['orderType', [['asc']]],
            'unknown column among several' => ['orderBy', ['created_at', 'secret_column']],
            'unknown direction among several' => ['orderType', ['asc', 'sideways']],
        ];
    }

    #[Test]
    #[DataProvider('rejectedSortProvider')]
    public function a_sort_outside_the_configuration_fails_validation_without_reaching_the_database(string $key, string|array $value): void
    {
        $admin = $this->admin();

        $statements = $this->recordStatements();

        $response = $this->actingAs($admin, 'admin')
            ->getJson(route('admin_list_data', ['section' => 'articles']).'?'.http_build_query([$key => $value] + ['orderBy' => 'created_at', 'orderType' => 'asc']));

        $response->assertJsonValidationErrors($key);

        $this->assertSame([], array_values(array_filter($statements(), fn (string $sql): bool => preg_match('/\bfrom\s+["`]?articles["`]?\b/i', $sql) === 1
        )), 'Invalid sorting must not execute the article list query.');
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<mixed>
     */
    private function titles(array $rows): array
    {
        return array_map(fn (array $row): mixed => collect($row['cells'])->firstWhere('column', 'title')['value'], $rows);
    }

    /**
     * The direction and rank each named header column carries, keyed by column.
     *
     * @param  list<array<string, mixed>>  $columns
     * @param  list<string>  $keys
     * @return array<string, array{mixed, mixed}>
     */
    private function headerSorts(array $columns, array $keys): array
    {
        $byKey = collect($columns)->keyBy('key');

        return collect($keys)->mapWithKeys(fn (string $key): array => [$key => [$byKey[$key]['sortDirection'], $byKey[$key]['sortRank']]])->all();
    }

    /**
     * @return callable(): list<string>
     */
    private function recordStatements(): callable
    {
        $statements = [];

        DB::listen(function ($query) use (&$statements): void {
            $statements[] = $query->sql;
        });

        return function () use (&$statements): array {
            return $statements;
        };
    }

    private function createArticle(string $title, int $sort): void
    {
        $article = Article::factory()->create(['sort' => $sort]);

        foreach (['it', 'en'] as $locale) {
            $article->translateOrNew($locale)->title = $title;
            $article->translateOrNew($locale)->slug = str($title)->slug()->value();
        }

        $article->save();
    }

    private function admin(string $role = 'su', int $level = 1): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => $role, 'level' => $level]));

        return $adminUser;
    }
}
