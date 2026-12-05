<?php

namespace App\eraCms\Domain\Store\Cart;

use App\eraCms\Domain\Address\AddressDecorator;
use App\eraCms\Domain\Store\Action\TaxResolverAction;
use App\eraCms\Domain\Store\Discounts\CouponDiscountCalculator;
use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\Domain\Store\Payment\StandardPaymentFeeCalculator;
use App\eraCms\Domain\Store\Shipping\ShippingRateResolver;
use App\eraCms\Domain\Store\Shipping\ShippingRateResult;
use App\Models\Discount;
use App\Models\ShipmentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait CartPresenter
{
    public function isEmpty()
    {
        return $this->count_items < 1;
    }

    public function hasBillingAddress()
    {
        return $this->billing_address_id > 0;
    }

    /** @return Attribute<int, never> */
    protected function countItems(): Attribute
    {
        return new Attribute(get: function ($value): int {
            return $this->cart_items()->count();
        });
    }

    public function getCartProductPrice(): int
    {
        return $this->cart_items()->count();
    }

    public function addDiscount($code): bool
    {
        return $this->update(['discount_code' => $code]);
    }

    public function removeDiscount(): bool
    {
        return $this->update(['discount_code' => null]);
    }

    /** @return Attribute<mixed, never> */
    protected function discountAmount(): Attribute
    {
        return new Attribute(get: function ($value) {
            return optional($this->discount)->amount;
        });
    }

    /** @return Attribute<mixed, never> */
    protected function discountType(): Attribute
    {
        return new Attribute(get: function ($value) {
            return optional($this->discount)->type;
        });
    }

    /** @return Attribute<bool|null, never> */
    protected function discountIsValid(): Attribute
    {
        return new Attribute(get: function ($value, array $attributes): ?bool {
            $code = $attributes['discount_code'] ?? null;
            if (! $code) {
                return null;
            }

            $discount = Discount::getByCode($code)->first();

            return $discount instanceof Discount && $discount->checkDiscount();
        });
    }

    /** @return Attribute<string|null, never> */
    protected function discountLabel(): Attribute
    {
        return new Attribute(get: function ($value, array $attributes): ?string {
            $code = $attributes['discount_code'] ?? null;
            if ($code && ! $this->discount_is_valid) {
                return $code.' — '.__('store.order.discount.invalid');
            }

            if (optional($this->discount)->type == Discount::PERCENT) {
                return $code.' ('.$this->discount->amount.'%)';
            }

            return $code ?: null;
        });
    }

    /**
     * The Checkout Quote: what the cart costs now, line by line. Tax is
     * computed on the discounted products plus shipping and payment fee.
     */
    public function quote(): CheckoutQuote
    {
        [$products, $discount] = $this->productsAndDiscount();
        $rate = $this->shipping_method ? $this->shippingRateFor($this->shipping_method) : null;
        $shipping = $rate?->amount;
        $paymentFee = $this->payment_method
            ? round((float) new StandardPaymentFeeCalculator($this->payment_method)->calculateFee(), 2)
            : 0.0;
        $tax = new TaxResolverAction($this)->resolveTax($products - $discount + ($shipping ?? 0) + $paymentFee);

        return new CheckoutQuote($products, $discount, $shipping, $paymentFee, $tax, $rate?->refusal);
    }

    /**
     * The Shipping Rate of this Cart by the given method, selected or not: the Cart is left unchanged.
     * Null while shipping is disabled.
     */
    public function shippingRateFor(ShipmentMethod $method): ?ShippingRateResult
    {
        return app(ShippingRateResolver::class)->rate($this, $method);
    }

    /**
     * Products minus the discount, the amount the shipping rule measures.
     * Unlike quote(), it needs no shipping, payment method or tax.
     */
    public function discountedProducts(): float
    {
        [$products, $discount] = $this->productsAndDiscount();

        return round($products - $discount, 2);
    }

    /**
     * @return array{float, float} the products and the discount, capped to the products
     */
    private function productsAndDiscount(): array
    {
        $products = round(StoreHelper::getCartTotal($this), 2);

        return [$products, round(min(new CouponDiscountCalculator($this)->calculateDiscount(), $products), 2)];
    }

    /** @return Attribute<mixed, never> */
    protected function shipmentLastname(): Attribute
    {
        return new Attribute(get: function ($value) {
            $lastname = (auth_user()) ? auth_user()->lastname : '';

            return data_get($this->shipping_address, 'lastname', $lastname);
        });
    }

    /** @return Attribute<mixed, never> */
    protected function shipmentFirstname(): Attribute
    {
        return new Attribute(get: function ($value) {
            $firstname = (auth_user()) ? auth_user()->firstname : '';

            return data_get($this->shipping_address, 'firstname', $firstname);
        });
    }

    /** @return Attribute<mixed, never> */
    protected function shipmentEmail(): Attribute
    {
        return new Attribute(get: function ($value) {
            $email = (auth_user()) ? auth_user()->email : '';

            return data_get($this->shipping_address, 'email', $email);
        });
    }

    /** @return Attribute<mixed, never> */
    protected function billingLastname(): Attribute
    {
        return new Attribute(get: function ($value) {
            $lastname = (auth_user()) ? auth_user()->lastname : '';

            return data_get($this->billing_address, 'lastname', $lastname);
        });
    }

    /** @return Attribute<mixed, never> */
    protected function billingFirstname(): Attribute
    {
        return new Attribute(get: function ($value) {
            $firstname = (auth_user()) ? auth_user()->firstname : '';

            return data_get($this->billing_address, 'firstname', $firstname);
        });
    }

    /** @return Attribute<mixed, never> */
    protected function billingEmail(): Attribute
    {
        return new Attribute(get: function ($value) {
            $email = (auth_user()) ? auth_user()->email : '';

            return data_get($this->billing_address, 'email', $email);
        });
    }

    public function prefillAddressIfPresent(): void
    {
        if ($this->shipping_address_id !== null) {
            return;
        }

        if (auth_user()) {
            $latestOrder = optional(auth_user()->orders())->latest()->first();
            if ($latestOrder) {
                $this->shipping_address_id = $latestOrder->shipping_address_id;
                $this->save();
            }
        }
    }

    public function minimumOrderAmount(): float
    {
        $user = $this->user ?? auth_user();
        $minimum = $user instanceof User ? $user->company?->getAttribute('min_order_amount') : null;

        return (float) ($minimum ?? config('eraCms.store.min_order_amount'));
    }

    /** @return Attribute<bool, never> */
    protected function isPlaceable(): Attribute
    {
        return new Attribute(
            get: fn ($value): bool => ! StoreFeatures::hasMinOrderAmount() || $this->discountedProducts() >= $this->minimumOrderAmount()
        );
    }

    protected function billingAddressLabel(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => new AddressDecorator(address: $this->display_billing_address)
        );
    }

    protected function shippingAddressLabel(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => new AddressDecorator(address: $this->shipping_address)
        );
    }

    public function shippingAddressSummary(): string
    {
        $address = $this->shipping_address;

        return $address ? new AddressDecorator($address)->shortAddressLabel() : '';
    }
}
