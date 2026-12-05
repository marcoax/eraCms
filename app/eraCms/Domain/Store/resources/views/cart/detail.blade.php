@extends('website.app')
@section('content')
    <x-eracms_store-min-order-amount-banner-component class="cart-banner" />
    <section class="cart-page">
        <div class="home-container">
            @if (isset($cart))
                <cart-resume
                    :cart-data="{{ json_encode($cart) }}"
                    cart-url="{{ url_locale('order-submit') }}"
                    back-url="{{ route('shop.index') }}"
                    title="{{ trans('store.cart.title') }}"
                >
                </cart-resume>
            @else
                <div class="cart-heading">
                    <h1 class="home-title-hero">{{ trans('store.cart.title') }}</h1>
                </div>
                <div class="cart-empty">
                    <span class="cart-empty__icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 7h14l-1.5 12h-11z"></path><path d="M9 7a3 3 0 0 1 6 0"></path></svg>
                    </span>
                    <span class="cart-empty__text">{!! __('store.cart.empty') !!}</span>
                    <a href="{{ route('shop.index') }}" class="cart-empty__back">{{ __('store.cart.back') }}</a>
                </div>
            @endif
        </div>
    </section>
@endsection
