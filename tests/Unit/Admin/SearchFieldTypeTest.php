<?php

namespace Tests\Unit\Admin;

use App\eraCms\Admin\Dictionary\SearchFieldType;
use App\eraCms\Admin\Dictionary\UnknownSearchFieldTypeException;
use App\Models\Article;
use App\Models\Widget;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The constraint each searchable field type applies to the admin list query.
 */
class SearchFieldTypeTest extends TestCase
{
    /**
     * @return array<string, array{SearchFieldType, array<string, mixed>, string}>
     */
    public static function equalsOrLikeProvider(): array
    {
        return [
            'text matches a substring' => [SearchFieldType::TEXT, [], "\"code\" like '%abc%'"],
            'strict mode matches the exact value' => [SearchFieldType::SELECT, ['mode' => 'strict'], "\"code\" = 'abc'"],
            'a field keyed by id matches the exact value' => [SearchFieldType::SUGGEST, ['value' => 'id'], "\"code\" = 'abc'"],
            'number without strict mode matches a substring' => [SearchFieldType::NUMBER, [], "\"code\" like '%abc%'"],
        ];
    }

    /**
     * @param  array<string, mixed>  $field
     */
    #[Test]
    #[DataProvider('equalsOrLikeProvider')]
    public function value_types_match_exactly_only_when_strict_or_keyed_by_id(SearchFieldType $type, array $field, string $expected): void
    {
        $query = Widget::query();

        $type->applyTo($query, 'code', $field, 'abc');

        $this->assertStringContainsString($expected, $query->toRawSql());
    }

    #[Test]
    public function relation_filters_through_the_configured_relation(): void
    {
        $query = Article::query();

        SearchFieldType::RELATION->applyTo($query, 'parent_id', ['relation' => 'parent', 'value' => 'id'], 23);

        $sql = $query->toRawSql();
        $this->assertStringContainsString('where exists (select * from "articles" as', $sql);
        $this->assertStringContainsString('= "articles"."parent_id" and "id" = 23)', $sql);
    }

    #[Test]
    public function integer_matches_the_exact_value(): void
    {
        $query = Widget::query();

        SearchFieldType::INTEGER->applyTo($query, 'is_active', [], '1');

        $this->assertStringContainsString("\"is_active\" = '1'", $query->toRawSql());
    }

    #[Test]
    public function date_matches_the_day_written_with_slashes(): void
    {
        $query = Widget::query();

        SearchFieldType::DATE->applyTo($query, 'created_at', [], '17/09/2026');

        $this->assertStringContainsString("strftime('%Y-%m-%d', \"created_at\") = cast('2026-09-17' as text)", $query->toRawSql());
    }

    #[Test]
    public function date_range_with_both_dates_filters_between_them_once(): void
    {
        $bounds = ['from_date' => '01/09/2026', 'to_date' => '17/09/2026'];
        $query = Widget::query();

        SearchFieldType::DATE_RANGE->applyTo($query, 'from_date', ['field' => 'date_start'], '01/09/2026', $bounds);
        SearchFieldType::DATE_RANGE->applyTo($query, 'to_date', ['field' => 'date_start'], '17/09/2026', $bounds);

        $this->assertSame(
            "select * from \"widgets\" where \"date_start\" >= '2026-09-01' and \"date_start\" < '2026-09-18'",
            $query->toRawSql(),
        );
    }

    #[Test]
    public function date_range_with_one_date_matches_that_exact_day(): void
    {
        $query = Widget::query();

        SearchFieldType::DATE_RANGE->applyTo($query, 'from_date', ['field' => 'date_start'], '01/09/2026');

        $this->assertStringContainsString("strftime('%Y-%m-%d', \"date_start\") = cast('2026-09-01' as text)", $query->toRawSql());
    }

    #[Test]
    public function an_unknown_type_is_rejected(): void
    {
        $this->expectException(UnknownSearchFieldTypeException::class);

        SearchFieldType::fromField(['type' => 'txt']);
    }
}
