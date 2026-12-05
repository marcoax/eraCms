@extends('website.app')
@section('content')
    <div class="checkout-page">
        @include('eracms_store::cart.checkout_header', ['step' => 2])
        <div class="home-container checkout-layout">
            <div class="checkout-main">
                <div class="checkout-stack">
                    @include('eracms_store::cart.flash')
                    @include('eracms_store::cart.step_address_summary')
                    <form class="checkout-form" action="{{ url_locale('/cart/payment') }}" method="post">
                        {{ csrf_field() }}
                        <x-eracms_store-shipping-method-component :cart="$cart" />
                        <x-eracms_store-payment-method-component :cart="$cart" />
                        <div class="checkout-actions">
                            <a href="{{ route('store.cart.step_1') }}" class="checkout-back">← {{ __('store.order.addresses') }}</a>
                            <button type="submit" class="checkout-submit">{{ trans('store.cart.step.next_confirm') }}</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="checkout-side">
                <x-eracms_store-cart-products-widget :cart="$cart" />
            </div>
        </div>
    </div>
@endsection
