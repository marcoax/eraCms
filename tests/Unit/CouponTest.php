<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function coupon_code_must_be_unique()
    {
        $this->createCoupon(['code' => 'TEST']);
        $this->expectException('Illuminate\Database\QueryException');
        $this->createCoupon(['code' => 'TEST']);
    }
}
