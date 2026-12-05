@extends('website.app')
@section('content')
    <div class="checkout-page">
        @include('eracms_store::cart.checkout_header', ['step' => 1])
        <div class="home-container checkout-layout">
            <div class="checkout-main">
                @include('eracms_store::cart.address')
            </div>
            <div class="checkout-side">
                <x-eracms_store-cart-products-widget :cart="$cart" />
            </div>
        </div>
    </div>
@endsection
