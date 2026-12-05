@extends('website.app')
@section('content')
    <div class="checkout-page auth-page">
        <div class="home-container">
            <div class="checkout-heading">
                <h1 class="home-title-hero">{{ trans('store.cart.buy') }}</h1>
            </div>
            <div class="checkout-notice" role="status">{{ trans('store.order.guard') }}</div>
            <div class="checkout-auth">
                <section class="checkout-auth__card">
                    <span class="checkout-auth__eyebrow">{{ trans('store.order.registered_user') }}</span>
                    <h2 class="checkout-form__title">{{ trans('store.order.login') }}</h2>
                    @include('website.auth.form.login', ['standalone' => true, 'with_register' => true, 'inputIdPrefix' => 'checkout-login-'])
                </section>
                <section class="checkout-auth__card checkout-auth__card--register">
                    <span class="checkout-auth__eyebrow">{{ trans('store.order.register') }}</span>
                    <h2 class="checkout-form__title">{{ __('message.register') }}</h2>
                    @include('website.auth.form.register', ['standalone' => true, 'inputIdPrefix' => 'checkout-register-'])
                </section>
            </div>
        </div>
    </div>
@endsection
