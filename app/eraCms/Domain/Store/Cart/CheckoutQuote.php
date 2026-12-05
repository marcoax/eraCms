<?php

namespace App\eraCms\Domain\Store\Cart;

/**
 * What a Cart costs, line by line. Each line is rounded to two decimals and
 * the total is the sum of the rounded lines; formatting belongs to the views.
 * An unknown (null) line is left out of the total.
 */
readonly class CheckoutQuote
{
    public float $products;

    public float $discount;

    public ?float $shipping;

    public float $paymentFee;

    /** Null while unknown: by-country tax before the Cart has an address. */
    public ?float $tax;

    public float $total;

    public function __construct(float $products, float $discount, ?float $shipping, float $paymentFee, ?float $tax, public ?string $shippingRefusal = null)
    {
        $this->products = round($products, 2);
        $this->discount = round($discount, 2);
        $this->shipping = $shipping === null ? null : round($shipping, 2);
        $this->paymentFee = round($paymentFee, 2);
        $this->tax = $tax === null ? null : round($tax, 2);
        $this->total = round($this->discountedProducts() + ($this->shipping ?? 0) + $this->paymentFee + ($this->tax ?? 0), 2);
    }

    public function discountedProducts(): float
    {
        return round($this->products - $this->discount, 2);
    }
}
