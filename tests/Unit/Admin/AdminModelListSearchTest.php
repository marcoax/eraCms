<?php

namespace Tests\Unit\Admin;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Searchable\SearchService;
use App\Models\Article;
use App\Models\Category;
use App\Models\Country;
use App\Models\Widget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminModelListSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminConfigList = $this->getAdminEnvironmentSetUp();
    }

    #[Test]
    public function add_translatable_table()
    {
        $request = request();
        $objBuilder = (new SearchService(model: new Article, section: AdminSectionConfig::fromArray($this->adminConfigList['articles'], 'articles')))->handle(request: $request);
        $this->assertStringContainsStringIgnoringCase(Article::getTranslationsTable(), $objBuilder->toRawSql());
    }

    #[Test]
    public function add_filter()
    {
        $request = request();
        $valuesToAdd = ['parent_id' => 23];
        $request->merge($valuesToAdd);
        $objBuilder = (new SearchService(model: new Article, section: AdminSectionConfig::fromArray($this->adminConfigList['articles'], 'articles')))->handle(request: $request);
        $this->assertStringContainsStringIgnoringCase('parent_id', $objBuilder->toRawSql());
    }

    #[Test]
    public function widget_active_filter_uses_the_is_active_column(): void
    {
        $activeWidget = Widget::factory()->create(['is_active' => true]);
        Widget::factory()->create(['is_active' => false]);

        $request = request();
        $request->merge(['is_active' => '1']);

        $widgets = (new SearchService(model: new Widget, section: AdminSectionConfig::fromArray($this->adminConfigList['widgets'], 'widgets')))
            ->handle(request: $request)
            ->get();

        $this->assertSame([$activeWidget->id], $widgets->modelKeys());
    }

    #[Test]
    public function test_add_with_count(): void
    {

        $request = request();
        $objBuilder = (new SearchService(model: new Category, section: AdminSectionConfig::fromArray($this->adminConfigList['categories'], 'categories')))->handle(request: $request);
        $this->assertStringContainsStringIgnoringCase('products_count', $objBuilder->toRawSql());

    }

    #[DataProvider('searchDataProvider')]
    #[Test]
    public function test_list_query_attribute($value, $expected): void
    {

        $request = request();
        $request->merge($value);
        $objBuilder = (new SearchService(model: new Country, section: AdminSectionConfig::fromArray($this->adminConfigList['countries'], 'countries')))->handle(request: $request);
        $this->assertStringContainsStringIgnoringCase($expected, $objBuilder->toRawSql());

    }

    #[Test]
    public function country_search_combines_name_and_iso_code(): void
    {
        $matchingCountry = Country::factory()->create(['name' => 'Italy', 'iso_code' => 'IT']);
        Country::factory()->create(['name' => 'Italy', 'iso_code' => 'FR']);
        $section = AdminSectionConfig::fromArray($this->adminConfigList['countries'], 'countries');
        $request = Request::create('/', 'GET', ['name' => 'Italy', 'iso_code' => 'IT']);

        $countries = (new SearchService(new Country, $section))->handle($request)->get();

        $this->assertSame([$matchingCountry->id], $countries->modelKeys());
    }

    #[Test]
    public function configured_select_subquery_filter_and_counts_are_applied_together(): void
    {
        $widget = Widget::factory()->create(['is_active' => true]);
        Widget::factory()->create(['is_active' => false]);
        $section = AdminSectionConfig::fromArray([
            'field' => [],
            'addSelect' => ['widgets.*', DB::raw('7 as configured_value')],
            'selectSub' => ['query' => DB::query()->selectRaw('11'), 'field' => 'subquery_value'],
            'whereFilter' => 'is_active = 1',
            'withCount' => ['translations'],
        ]);

        $results = (new SearchService(new Widget, $section))->handle(Request::create('/'))->get();

        $this->assertSame([$widget->id], $results->modelKeys());
        $this->assertSame(7, $results->sole()->configured_value);
        $this->assertSame(11, $results->sole()->subquery_value);
        $this->assertSame($widget->translations()->count(), $results->sole()->translations_count);
    }

    #[Test]
    #[DataProvider('joinConfigurationProvider')]
    public function joins_preserve_configured_keys_and_absent_key_defaults(array $join, string $expectedJoin): void
    {
        $section = AdminSectionConfig::fromArray(array_merge([
            'field' => [],
            'joinTable' => 'countries',
            'joinFields' => ['countries.name as country_name'],
        ], $join));

        $query = (new SearchService(new Widget, $section))->handle(Request::create('/'));

        $this->assertStringContainsString($expectedJoin, $query->toSql());
        $this->assertSame(['widgets.*', 'countries.name as country_name'], $query->getQuery()->columns);
    }

    public static function joinConfigurationProvider(): array
    {
        return [
            'default keys' => [[], 'left join "countries" on "countries"."id" = "widgets"."country_id"'],
            'custom keys' => [
                ['foreignJoinKey' => 'iso_code', 'localJoinKey' => 'code'],
                'left join "countries" on "countries"."iso_code" = "widgets"."code"',
            ],
            'null keys do not become defaults' => [
                ['foreignJoinKey' => null, 'localJoinKey' => null],
                'left join "countries" on "countries"."" = "widgets".""',
            ],
        ];
    }

    #[Test]
    public function an_empty_join_table_does_not_select_join_fields(): void
    {
        $section = AdminSectionConfig::fromArray([
            'field' => [],
            'joinTable' => '   ',
            'joinFields' => ['countries.name'],
        ]);

        $query = (new SearchService(new Widget, $section))->handle(Request::create('/'));

        $this->assertNull($query->getQuery()->joins);
        $this->assertNull($query->getQuery()->columns);
    }

    public static function searchDataProvider(): array
    {
        return [
            [['name' => 'Italy'], "\"name\" like '%Italy%' "],
            [['orderBy' => 'iso_code', 'orderType' => 'DESC'], 'order by "iso_code" desc'],
        ];
    }
}
