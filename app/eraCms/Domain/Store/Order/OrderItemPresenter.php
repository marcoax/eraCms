<?php

namespace App\eraCms\Domain\Store\Order;

use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * How an order line shows its Price Rule reduction, from the values recorded on it only:
 * the rules of today never take part. The rule label is recorded too, in reduction_label.
 */
trait OrderItemPresenter
{
    /**
     * @return Attribute<float, never>
     */
    protected function fullTotal(): Attribute
    {
        return new Attribute(
            get: fn ($value, array $attributes): float => round((float) $attributes['price'] * (int) $attributes['quantity'], 2),
        );
    }
}
