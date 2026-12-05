<?php

namespace App\eraCms\Domain\Store\Action;

use App\eraCms\Tools\CodeGeneratorHelper;
use App\Models\Discount;

class CreateCouponAction
{
    protected int $length = 8;

    protected int $number_of_use = 1;

    protected string $coupon_code;

    protected array $attributes = [];

    public function __construct(protected string $discount_type, protected int $discount_amount) {}

    public function execute(): mixed
    {
        return $this->createCoupon();
    }

    public function createCoupon(): mixed
    {
        $this->coupon_code = $this->generateCode();
        $this->attributes = [
            'code' => $this->coupon_code,
            'amount' => $this->discount_amount,
            'uses' => $this->number_of_use,
            'type' => $this->discount_type,
            'is_active' => 1,
        ];
        $discount = new Discount;

        return tap($discount->newModelInstance($this->attributes), fn ($instance) => $instance->save())->code;
    }

    /**
     * @return $this
     */
    public function setNumberOfUse($number_of_use): self
    {
        $this->number_of_use = $number_of_use;

        return $this;
    }

    /**
     * @return $this
     */
    public function setCouponLength($length): self
    {
        $this->length = $length;

        return $this;
    }

    public function generateCode(): string
    {
        $options = ['model' => 'Discount',
            'field' => 'code',
            'length' => $this->length,
            'type' => 'alpha_num_uppercase',
            'unique' => true,
        ];

        return new CodeGeneratorHelper()->handleGenerator($options);
    }
}
