<?php

namespace Tests\Unit;

use App\Models\Widget;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WidgetDisplayWindowTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function widget(?string $date_start, ?string $date_end): Widget
    {
        $widget = new Widget;
        $widget->date_start = $date_start;
        $widget->date_end = $date_end;

        return $widget;
    }

    #[Test]
    public function widget_without_dates_is_inside_the_display_window(): void
    {
        $this->assertTrue($this->widget(null, null)->inDisplayWindow());
    }

    #[Test]
    public function widget_starting_in_the_future_is_outside_the_display_window(): void
    {
        Carbon::setTestNow('2026-07-30 10:00:00');

        $this->assertFalse($this->widget('2026-08-01', null)->inDisplayWindow());
    }

    #[Test]
    public function widget_ended_in_the_past_is_outside_the_display_window(): void
    {
        Carbon::setTestNow('2026-07-30 10:00:00');

        $this->assertFalse($this->widget(null, '2026-07-28')->inDisplayWindow());
    }

    #[Test]
    public function widget_starting_today_is_inside_the_display_window(): void
    {
        Carbon::setTestNow('2026-07-30 10:00:00');

        $this->assertTrue($this->widget('2026-07-30', null)->inDisplayWindow());
    }

    #[Test]
    public function widget_ending_today_is_inside_the_display_window_late_in_the_evening(): void
    {
        Carbon::setTestNow('2026-07-30 23:59:00');

        $this->assertTrue($this->widget(null, '2026-07-30')->inDisplayWindow());
    }

    #[Test]
    public function widget_with_only_a_past_start_date_is_inside_the_display_window(): void
    {
        Carbon::setTestNow('2026-07-30 10:00:00');

        $this->assertTrue($this->widget('2026-07-01', null)->inDisplayWindow());
    }

    #[Test]
    public function widget_with_only_a_future_end_date_is_inside_the_display_window(): void
    {
        Carbon::setTestNow('2026-07-30 10:00:00');

        $this->assertTrue($this->widget(null, '2026-08-31')->inDisplayWindow());
    }

    #[Test]
    public function the_admin_form_exposes_both_dates_on_the_same_row(): void
    {
        $fieldspec = (new Widget)->getFieldSpec();

        $this->assertSame('datepicker', $fieldspec['date_start']['cssClass']);
        $this->assertSame('datepicker', $fieldspec['date_end']['cssClass']);
        $this->assertSame('start', $fieldspec['date_start']['row-item']);
        $this->assertSame('stop', $fieldspec['date_end']['row-item']);
        $this->assertSame('Date start', $fieldspec['date_start']['label']);
        $this->assertSame('Date end', $fieldspec['date_end']['label']);
    }
}
