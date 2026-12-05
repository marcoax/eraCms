<?php

namespace App\eraCms\Domain\Store\Order;

use App\eraCms\Domain\Store\StoreHelper;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function __;

trait OrderPresenter
{
    public function getProductsCostDisplayAttribute()
    {
        return StoreHelper::formatPrice($this->products_cost);
    }

    public function getShippingCostDisplayAttribute()
    {
        return StoreHelper::formatPrice($this->shipping_cost);
    }

    public function getVatCostDisplayAttribute()
    {
        return StoreHelper::formatPrice($this->vat_cost);
    }

    public function getTotalCostDisplayAttribute()
    {
        return StoreHelper::formatPrice($this->total_cost);
    }

    public function getOrderReferenceAttribute()
    {
        return $this->reference;
    }

    public function getCouponDisplayAttribute()
    {
        return ($this->discount_code) ? $this->discount_code.'<br>'.StoreHelper::formatPrice($this->discount_amount) : '';
    }

    /**
     * Generate an eight-character uppercase order reference without assigning it to a model or saving it.
     */
    public static function generateReference()
    {
        $reference = strtoupper(Str::random(8));

        $validator = Validator::make(['reference' => $reference], ['id' => 'unique:orders,reference']);

        if ($validator->fails()) {
            return self::generateReference();
        }

        return $reference;
    }

    public function orderFeedback($description)
    {
        $description = str_replace('[reference]', $this->order_reference, $description);

        return str_replace('[order_email]', config('eraCms.website.option.app.email_order'), $description);
    }

    public function getPermalink()
    {
        return route('order.detail', ['order' => $this->token]);
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && (int) $this->user_id === (int) $user->id;
    }

    public function getUserDisplayAttribute()
    {
        return $this->user?->name;
    }

    /**
     * One line per ordered product, "quantity x description", left to the view to escape.
     */
    protected function productsDisplay(): Attribute
    {
        return new Attribute(
            get: fn (): array => $this->order_items()->get()
                ->map(fn ($item): string => $item->quantity.'x '.$item->product_description)
                ->all(),
        );
    }

    public function getPaymentMethodDisplayAttribute()
    {
        $payment = $this->payment;

        return ($payment)
            ? $payment->payment_method->title
            : '';
    }

    public function getDiscountLabel(): string
    {
        return '<span class="label">'.__('store.order.discount.title').' (<strong>'.$this->discount_code.'</strong>)</span>';
    }

    protected function PaymentLabel(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => new PaymentDecorator($this->payment)
        );
    }

    /**
     * notified_at_display: when the Order Notification went out, "d/m/Y H:i" in the app timezone;
     * null while the order is unnotified.
     *
     * @return Attribute<string|null, never>
     */
    protected function notifiedAtDisplay(): Attribute
    {
        return new Attribute(
            get: fn ($value, array $attributes) => isset($attributes['notified_at'])
                ? Carbon::parse($attributes['notified_at'])->format('d/m/Y H:i')
                : null,
        );
    }
}
