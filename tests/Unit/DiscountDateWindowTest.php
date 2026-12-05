<?php

namespace Tests\Unit;

use App\Models\Discount;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DiscountDateWindowTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    #[Test]
    public function discount_ended_yesterday_is_outside_its_period_at_midnight(): void
    {
        Carbon::setTestNow('2026-07-31 00:00:00');

        $discount = new Discount;
        $discount->date_end = '2026-07-30';

        $this->assertFalse($discount->inPeriod());
    }
}
