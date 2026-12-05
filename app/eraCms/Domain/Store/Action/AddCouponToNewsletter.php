<?php

namespace App\eraCms\Domain\Store\Action;

use App\eraCms\Website\Facades\EraFeatures;
use App\Models\Discount;
use Illuminate\Support\Str;

class AddCouponToNewsletter
{
    public function execute()
    {
        if (! EraFeatures::hasFeature('newsletter_add_welcome_coupon')) {
            return false;
        }
        if ($discount_attributes = $this->getCouponAttributes()) {
            return new CreateCouponAction($discount_attributes[0], $discount_attributes[1])->execute();
        }

        return false;
    }

    private function getCouponAttributes(): ?array
    {
        $coupon_value = EraFeatures::getFeature('newsletter_coupon_discount_amount');
        if ($coupon_value) {
            $discount_amount = $this->getCouponAmount($coupon_value);
            $discount_type = $this->getCouponType($coupon_value);

            return [$discount_type, $discount_amount];
        }

        return null;
    }

    private function getCouponType($coupon_value): string
    {
        return (Str::of($coupon_value)->trim()->contains('%'))
            ? Discount::PERCENT
            : Discount::AMOUNT;
    }

    private function getCouponAmount($coupon_value): int
    {
        return (int) $coupon_value;
    }
}
