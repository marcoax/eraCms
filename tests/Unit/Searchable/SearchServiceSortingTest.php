<?php

namespace Tests\Unit\Searchable;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Searchable\SearchService;
use App\Models\Article;
use App\Models\Example;
use App\Models\ProductAttributeGroupType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use UnexpectedValueException;

/**
 * The list ordering is a contract of the section configuration: the request names
 * a configured column alias, never a database expression.
 */
class SearchServiceSortingTest extends TestCase
{
    #[Test]
    public function a_configured_alias_orders_by_its_own_column(): void
    {
        $sql = $this->sqlForRequest(['orderBy' => 'created_at', 'orderType' => 'desc']);

        $this->assertStringContainsString('order by "articles"."created_at" desc, "articles"."id" asc', $sql);
    }

    #[Test]
    public function a_configured_alias_is_resolved_to_its_order_field(): void
    {
        $sql = $this->sqlForRequest(['orderBy' => 'title', 'orderType' => 'asc']);

        $this->assertStringContainsString('order by "article_translations"."title" asc', $sql);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedColumnProvider(): array
    {
        return [
            'unknown column' => ['password'],
            'column that exists but is not orderable' => ['image'],
            'the resolved order field itself' => ['article_translations.title'],
            'sql injection' => ['id; drop table articles --'],
            'subquery injection' => ['(select 1)'],
        ];
    }

    #[Test]
    #[DataProvider('rejectedColumnProvider')]
    public function an_alias_outside_the_configured_allowlist_is_a_validation_error(string $orderBy): void
    {
        $this->assertRejects(['orderBy' => $orderBy, 'orderType' => 'asc'], 'orderBy');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedDirectionProvider(): array
    {
        return [
            'unknown direction' => ['sideways'],
            'sql injection' => ['asc, (select 1)'],
        ];
    }

    #[Test]
    #[DataProvider('rejectedDirectionProvider')]
    public function a_direction_outside_asc_or_desc_is_a_validation_error(string $orderType): void
    {
        $this->assertRejects(['orderBy' => 'created_at', 'orderType' => $orderType], 'orderType');
    }

    #[Test]
    public function a_sort_list_orders_by_each_alias_in_priority_order(): void
    {
        $sql = $this->sqlForRequest(['orderBy' => ['sort', 'title'], 'orderType' => ['desc', 'asc']]);

        $this->assertStringContainsString('order by "sort" desc, "article_translations"."title" asc', $sql);
    }

    #[Test]
    public function a_sort_list_keeps_three_distinct_aliases_and_defaults_a_missing_direction(): void
    {
        $sql = $this->sqlForRequest(['orderBy' => ['sort', 'sort', 'title', 'is_active', 'created_at'], 'orderType' => ['desc', 'asc']]);

        $this->assertStringContainsString('order by "sort" desc, "article_translations"."title" asc, "is_active" asc', $sql);
        $this->assertStringNotContainsString('created_at', $sql);
    }

    #[Test]
    public function an_empty_request_value_falls_back_to_the_configured_default(): void
    {
        $sql = $this->sqlForRequest(['orderBy' => '', 'orderType' => '']);

        $this->assertStringContainsString('order by "sort" asc, "article_translations"."title" asc', $sql);
    }

    #[Test]
    public function the_configured_multi_column_default_still_orders_the_list(): void
    {
        $sql = $this->sqlForRequest([]);

        $this->assertStringContainsString('order by "sort" asc, "article_translations"."title" asc, "articles"."id" asc', $sql);
    }

    #[Test]
    public function a_configured_default_naming_a_translated_attribute_joins_the_translations(): void
    {
        $sql = $this->sqlForRequest([], new ProductAttributeGroupType, 'productattributegrouptypes');

        $this->assertStringContainsString('product_attribute_group_type_translations', $sql);
        $this->assertStringContainsString('order by "t"."title" asc, "product_attribute_group_types"."id" asc', $sql);
    }

    #[Test]
    public function two_translated_aliases_join_the_translations_once_and_order_by_each(): void
    {
        $config = AdminSectionConfig::fromArray([
            'model' => 'Example',
            'field' => [
                'title' => ['type' => 'text', 'field' => 'title', 'orderable' => true],
                'slug' => ['type' => 'text', 'field' => 'slug', 'orderable' => true],
            ],
        ], 'examples');

        $sql = $this->sqlForConfig(['orderBy' => ['title', 'slug'], 'orderType' => ['asc', 'desc']], new Example, $config);

        $this->assertSame(1, substr_count($sql, 'as "t"'), 'The translations table must be joined once, whatever the number of translated sorts.');
        $this->assertStringContainsString('order by "t"."title" asc, "t"."slug" desc, "examples"."id" asc', $sql);
    }

    #[Test]
    public function aliases_resolving_to_the_same_column_order_by_it_once_and_free_the_slot(): void
    {
        $sql = $this->sqlForRequest(
            ['orderBy' => ['title', 'readonly', 'custom', 'sort', 'is_active', 'created_at'], 'orderType' => ['asc', 'desc', 'desc', 'desc', 'asc', 'asc']],
            new Example,
            'examples',
        );

        $this->assertStringContainsString('order by "t"."title" asc, "sort" desc, "is_active" asc', $sql);
        $this->assertStringNotContainsString('"t"."title" desc', $sql);
        $this->assertStringNotContainsString('created_at', $sql);
    }

    #[Test]
    public function a_configured_default_direction_is_read_case_insensitively(): void
    {
        $config = AdminSectionConfig::fromArray(['model' => 'Article', 'orderBy' => 'sort', 'orderType' => 'DESC'], 'articles');

        $this->assertStringContainsString('order by "sort" desc', $this->sqlForConfig([], new Article, $config));
    }

    #[Test]
    public function a_configured_default_direction_other_than_asc_or_desc_is_a_configuration_error(): void
    {
        $config = AdminSectionConfig::fromArray(['model' => 'Article', 'orderBy' => 'sort', 'orderType' => 'dsec'], 'articles');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Invalid orderType [dsec] for admin section [articles].');

        $this->sqlForConfig([], new Article, $config);
    }

    /**
     * @param  array<string, string>  $query
     */
    private function assertRejects(array $query, string $expectedKey): void
    {
        try {
            $this->sqlForRequest($query);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($expectedKey, $exception->errors());

            return;
        }

        $this->fail('The request was accepted instead of failing validation.');
    }

    /**
     * @param  array<string, string|list<string>>  $query
     */
    private function sqlForRequest(array $query, ?Model $model = null, string $section = 'articles'): string
    {
        return $this->sqlForConfig($query, $model ?? new Article, AdminSectionConfig::forSection($section));
    }

    /**
     * @param  array<string, string|list<string>>  $query
     */
    private function sqlForConfig(array $query, Model $model, AdminSectionConfig $config): string
    {
        return new SearchService(model: $model, section: $config)
            ->handle(Request::create('/', 'GET', $query))
            ->toSql();
    }
}
