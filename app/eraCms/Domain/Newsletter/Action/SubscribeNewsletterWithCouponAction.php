<?php

namespace App\eraCms\Domain\Newsletter\Action;

use App\eraCms\Domain\Newsletter\Contract\SubscribesNewsletter;
use App\eraCms\Domain\Store\Action\AddCouponToNewsletter;
use App\Models\Newsletter;
use Illuminate\Support\Facades\Validator;

class SubscribeNewsletterWithCouponAction extends SubscribeNewsletter implements SubscribesNewsletter
{
    public function execute($attributes): mixed
    {
        $validator = Validator::make($attributes->all(), $attributes->rules());
        $this->addCoupon()->addLocale();

        $validated = $validator->safe()->merge($this->attributes_bag);

        return Newsletter::create($validated->all());
    }

    private function addCoupon(): static
    {
        $coupon_code = (new AddCouponToNewsletter)->execute();
        if ($coupon_code) {
            $this->attributes_bag['coupon_code'] = $coupon_code;
        }

        return $this;
    }
}
