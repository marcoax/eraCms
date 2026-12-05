<?php

namespace Tests\Unit;

use App\Models\Course;
use App\Models\Discount;
use App\Models\Example;
use App\Models\News;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Widget;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ModelCastsComplianceTest extends TestCase
{
    /**
     * Every calendar column in the application, cast as plain `date`.
     *
     * The format argument is the point of this test. `date:Y-m-d` also changes
     * what is *stored*, dropping the `00:00:00` that a query binding a `Carbon`
     * still carries; under SQLite the two are then compared as strings and a
     * row dated today falls out of a `>= today()` filter.
     *
     * @return array<string, array{class-string, string}>
     */
    public static function calendarColumns(): array
    {
        return [
            'news.published_at' => [News::class, 'published_at'],
            'example.date' => [Example::class, 'date'],
            'course.date_start' => [Course::class, 'date_start'],
            'course.date_end' => [Course::class, 'date_end'],
            'discount.date_start' => [Discount::class, 'date_start'],
            'discount.date_end' => [Discount::class, 'date_end'],
            'widget.date_start' => [Widget::class, 'date_start'],
            'widget.date_end' => [Widget::class, 'date_end'],
            'product_variant.available_at' => [ProductVariant::class, 'available_at'],
            'user.dob' => [User::class, 'dob'],
        ];
    }

    #[DataProvider('calendarColumns')]
    public function test_every_calendar_column_is_cast_as_a_plain_date(string $model, string $column): void
    {
        $casts = (new $model)->getCasts();

        $this->assertArrayHasKey($column, $casts, "{$model}::{$column} is not cast at all");
        $this->assertSame('date', $casts[$column], "{$model}::{$column} must be cast as 'date', with no format argument");
    }
}
