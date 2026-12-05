<h2 class="checkout-form__title">{{ trans('store.cart.confirm') }}</h2>
<div class="checkout-review">
    <div class="checkout-review__card">
        <span class="checkout-review__head">
            <span class="checkout-review__label">{{ trans('store.order.shipping') }}</span>
            <a href="{{ route('store.cart.step_1') }}" aria-label="{{ __('store.cart.step.edit') }}: {{ trans('store.order.shipping') }}">{{ __('store.cart.step.edit') }}</a>
        </span>
        <span class="checkout-review__value">{!! $cart->shipping_address_label !!}</span>
    </div>
    <div class="checkout-review__card">
        <span class="checkout-review__head">
            <span class="checkout-review__label">{{ trans('store.order.billing') }}</span>
            <a href="{{ route('store.cart.step_1') }}" aria-label="{{ __('store.cart.step.edit') }}: {{ trans('store.order.billing') }}">{{ __('store.cart.step.edit') }}</a>
        </span>
        <span class="checkout-review__value">{!! $cart->billing_address_label !!}</span>
    </div>
    @if ($cart->displayShippingCost())
        <div class="checkout-review__card">
            <span class="checkout-review__head">
                <span class="checkout-review__label">{{ trans('store.shipping.method') }}</span>
                <a href="{{ route('store.cart.payment') }}" aria-label="{{ __('store.cart.step.edit') }}: {{ trans('store.shipping.method') }}">{{ __('store.cart.step.edit') }}</a>
            </span>
            <span class="checkout-review__value">{{ $cart->shipping_method->title }}</span>
        </div>
    @endif
    <div class="checkout-review__card">
        <span class="checkout-review__head">
            <span class="checkout-review__label">{{ trans('store.payment.method') }}</span>
            <a href="{{ route('store.cart.payment') }}" aria-label="{{ __('store.cart.step.edit') }}: {{ trans('store.payment.method') }}">{{ __('store.cart.step.edit') }}</a>
        </span>
        <span class="checkout-review__value">{{ $cart->payment_method->title }}</span>
    </div>
</div>
<form action="{{ route('store.order.send') }}" method="POST" id="order_confirm" class="checkout-field">
    @csrf
    <input type="hidden" name="quoted_total" value="{{ $cart->quote()->total }}" />
    <label for="notes">{{ trans('store.cart.notes') }}</label>
    <textarea id="notes" name="notes" rows="3">{{ $cart->notes }}</textarea>
</form>
