<?php

namespace App\eraCms\Domain\Newsletter;

trait NewsletterPresenter
{
    public function getCouponUrlAttribute(): string
    {
        return config('app.url').'?'.http_build_query(['coupon' => $this->coupon_code]);
    }
}
