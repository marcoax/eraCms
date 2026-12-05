@extends('website.app')
@section('content')
    <div class="order-confirmed">
        <div class="home-container order-confirmed__inner">
            <h1 class="order-confirmed__title">{{ __('store.order.thanks') }}</h1>
            <p class="order-confirmed__lead">{{ __('store.order.received') }}</p>
            <div class="order-confirmed__reference">
                <span class="order-confirmed__label">{{ __('store.order.reference') }}</span>
                <span class="order-confirmed__value">{{ $order->order_reference }}</span>
            </div>
            <div class="order-confirmed__feedback">
                {!! $order->orderFeedback(optional($payment->payment_method)->description) !!}
                <p>{{ __('store.order.info') }} <strong>{{ $order->order_reference }}</strong></p>
            </div>
            @include('shared.notification')
            <div class="order-confirmed__actions">
                <a href="{{ $order->getPermalink() }}" class="order-confirmed__primary">{{ __('store.order.view_order') }}</a>
                <a href="{{ route('shop.index') }}" class="order-confirmed__secondary">{{ __('store.order.back_to_shop') }}</a>
            </div>
        </div>
    </div>
@endsection
