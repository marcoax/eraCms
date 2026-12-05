<?php

namespace App\eraCms\Domain\Store\Shipping;

readonly class ShippingRateResult
{
    private function __construct(public ?float $amount, public ?string $refusal, public ?string $note = null) {}

    /**
     * @param  string|null  $note  shown next to the cost on the shipping choice, as an invitation to the customer
     */
    public static function available(float $amount, ?string $note = null): self
    {
        return new self(round($amount, 2), null, $note);
    }

    public static function refused(string $reason): self
    {
        return new self(null, $reason);
    }
}
