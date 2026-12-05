<?php

namespace Tests\Unit;

use App\Models\Course;
use App\Models\News;
use App\Models\ProductVariant;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The date columns are owned by a `date` cast on every model, and the
 * presenters only decide how they are written for a given audience:
 * `DatePresenter::isoDate()` for the API, `NewsPresenter::getFormattedDate()`
 * and `getCardDate()` and `CoursePresenter::dateRange()` for the site pages.
 *
 * These tests read the properties rather than the raw attributes on purpose. An
 * assertion that goes through `getAttributes()` bypasses the cast, which is how
 * a broken accessor once kept this file green.
 */
class DatePresenterTest extends TestCase
{
    #[Test]
    public function the_model_holds_a_real_date_not_a_formatted_string(): void
    {
        $news = News::make();
        $news->setRawAttributes(['published_at' => '2026-03-04']);

        $this->assertInstanceOf(Carbon::class, $news->published_at);
        $this->assertSame('2026-03-04', $news->published_at->toDateString());
    }

    #[Test]
    public function it_serves_an_iso_calendar_date_to_the_api(): void
    {
        $news = News::make();
        $news->setRawAttributes(['published_at' => '2026-03-04']);

        $this->assertSame('2026-03-04', $news->isoDate('published_at'));
    }

    /**
     * The cast's `Y-m-d` shape only reaches `toArray()`. A resource builds its
     * payload by hand, so handing it the `Carbon` would serialize the date with
     * a time and shift it to UTC — `2026-03-04` would leave as `2026-03-03`.
     */
    #[Test]
    public function the_iso_date_is_not_the_utc_shifted_serialization(): void
    {
        $news = News::make();
        $news->setRawAttributes(['published_at' => '2026-03-04']);

        $this->assertSame('2026-03-04', $news->isoDate('published_at'));
        $this->assertStringStartsWith('2026-03-03', $news->published_at->jsonSerialize());
    }

    #[Test]
    public function it_normalises_a_stored_timestamp_to_a_calendar_date(): void
    {
        // The same column is `Y-m-d` under the SQL dump and `Y-m-d H:i:s` under
        // the migrations, so the presenter cannot just pass the raw value on.
        $course = Course::make();
        $course->setRawAttributes(['date_start' => '2026-03-04 00:00:00']);

        $this->assertSame('2026-03-04', $course->isoDate('date_start'));
    }

    #[Test]
    public function news_dates_use_the_site_date_format(): void
    {
        $news = News::make();
        $news->setRawAttributes(['published_at' => '2026-03-04']);

        $this->assertSame('04.03.2026', $news->getFormattedDate());
        $this->assertSame('04.03.2026', $news->getCardDate());

        config(['eraCms.website.option.date_format' => 'Y/m/d']);

        $this->assertSame('2026/03/04', $news->getFormattedDate());
        $this->assertSame('2026/03/04', $news->getCardDate());
    }

    #[Test]
    public function a_course_date_range_uses_the_site_date_format(): void
    {
        $course = Course::make();
        $course->setRawAttributes(['date_start' => '2026-03-04', 'date_end' => '2026-03-06']);

        $this->assertSame('04.03.2026 - 06.03.2026', $course->dateRange());

        config(['eraCms.website.option.date_format' => 'Y/m/d']);

        $this->assertSame('2026/03/04 - 2026/03/06', $course->dateRange());
    }

    /**
     * The defect being guarded: `Carbon::parse(null)` returns *now*, so a record
     * with no date used to claim today, and a different day tomorrow.
     */
    #[Test]
    public function a_missing_date_is_null_and_never_today(): void
    {
        $course = Course::make();
        $course->setRawAttributes(['date_start' => null]);

        $this->assertNull($course->date_start);
        $this->assertNull($course->isoDate('date_start'));

        $news = News::make();
        $news->setRawAttributes([]);

        $this->assertNull($news->isoDate('published_at'));
        $this->assertNull($news->getFormattedDate());
        $this->assertNull($news->getCardDate());
    }

    /**
     * The admin posts `d-m-Y`; the cast has to store a calendar date from it
     * rather than throw or reinterpret the day as the month.
     */
    #[Test]
    public function it_stores_a_date_typed_the_italian_way(): void
    {
        $news = News::make();
        $news->published_at = '04-03-2026';

        $this->assertSame('2026-03-04', $news->published_at->toDateString());
    }

    /**
     * `available_at` used to be served to the API in `d-m-Y` by an accessor,
     * and an empty column claimed today through `Carbon::parse(null)`.
     */
    #[Test]
    public function a_variant_serves_its_availability_as_an_iso_date(): void
    {
        $variant = ProductVariant::make();
        $variant->setRawAttributes(['available_at' => '2026-03-04']);

        $this->assertSame('2026-03-04', $variant->isoDate('available_at'));

        $undated = ProductVariant::make();
        $undated->setRawAttributes(['available_at' => null]);

        $this->assertNull($undated->isoDate('available_at'));
    }
}
