<?php

namespace Tests\Unit\Admin\Decorators;

use App\eraCms\Admin\Decorators\AdminForm\DateComponent;
use App\eraCms\Tools\ValueObject\Form\DatePickerObject;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DateComponentTest extends TestCase
{
    #[Test]
    public function a_date_renders_day_month_and_year(): void
    {
        $component = new DateComponent(new DatePickerObject()->toArray());

        $this->assertSame('15-04-2026', $component->getFormattedDate('2026-04-15 10:30:00'));
    }

    #[Test]
    public function a_datetime_renders_in_the_format_its_picker_declares(): void
    {
        $component = new DateComponent(new DatePickerObject(format: 'd-m-Y H:i')->toArray());

        $this->assertSame('15-04-2026 10:30', $component->getFormattedDate('2026-04-15 10:30:00'));
    }
}
