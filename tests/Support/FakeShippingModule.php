<?php

namespace Tests\Support;

use App\eraCms\Domain\Store\Contracts\ShippingRate;
use App\eraCms\Domain\Store\Shipping\ShippingRateResult;
use App\Models\Cart;
use App\Models\ShipmentMethod;
use Closure;

/**
 * A controlled shipping module: answers with the given closure, accepts the given options and counts its calls.
 */
class FakeShippingModule implements ShippingRate
{
    public int $calls = 0;

    /**
     * @param  Closure(Cart, ShipmentMethod): ShippingRateResult  $answer
     * @param  array<string, mixed>  $optionRules
     */
    public function __construct(private Closure $answer, private array $optionRules = []) {}

    public static function answering(ShippingRateResult $result): self
    {
        return new self(fn (): ShippingRateResult => $result);
    }

    /**
     * Charges the amount in the method's `rate` option, its one declared option.
     */
    public static function chargingTheRateOption(): self
    {
        return new self(
            fn (Cart $cart, ShipmentMethod $method): ShippingRateResult => ShippingRateResult::available($method->options['rate']),
            ['rate' => ['required', 'numeric', 'min:0']],
        );
    }

    public function rate(Cart $cart, ShipmentMethod $method): ShippingRateResult
    {
        $this->calls++;

        return ($this->answer)($cart, $method);
    }

    public function optionRules(): array
    {
        return $this->optionRules;
    }
}
