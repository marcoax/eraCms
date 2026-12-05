<div class="checkout-collapsed">
    <span class="checkout-collapsed__text">
        <span class="checkout-collapsed__label">1 · {{ __('store.order.addresses') }}</span>
        <span class="checkout-collapsed__value">{{ $cart->shippingAddressSummary() }}</span>
    </span>
    <a href="{{ route('store.cart.step_1') }}" class="checkout-collapsed__edit" aria-label="{{ __('store.cart.step.edit_address') }}">{{ __('store.cart.step.edit') }}</a>
</div>
