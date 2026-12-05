<form class="checkout-form" action="{{ url_locale('/cart/address') }}" method="post">
    {{ csrf_field() }}
    @include('eracms_store::form.cart_shipping_address', ['billingAddressIsDifferent' => $billingAddressIsDifferent])
    @include('eracms_store::form.cart_billing_address', ['billingAddressIsDifferent' => $billingAddressIsDifferent])
    <div class="checkout-actions">
        <a href="{{ route('store.cart') }}" class="checkout-back">← {{ __('store.order.back') }}</a>
        <button type="submit" class="checkout-submit">{{ trans('store.cart.step.next_payment') }}</button>
    </div>
</form>
