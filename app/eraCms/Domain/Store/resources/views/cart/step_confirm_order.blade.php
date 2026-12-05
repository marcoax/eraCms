@extends('website.app')
@section('content')
    <div class="checkout-page">
        @include('eracms_store::cart.checkout_header', ['step' => 3])
        <div class="home-container checkout-layout">
            <div class="checkout-main">
                @include('eracms_store::cart.flash')
                <div class="checkout-form">
                    @include('eracms_store::cart.confirm')
                    <div class="checkout-actions">
                        <a href="{{ route('store.cart.payment') }}" class="checkout-back">← {{ trans('store.cart.step.shipping_and_payment') }}</a>
                        <button form="order_confirm" type="submit" class="checkout-submit checkout-submit--confirm send_order">
                            {{ trans('store.order.confirm') }}
                        </button>
                    </div>
                </div>
            </div>
            <div class="checkout-side">
                <x-eracms_store-cart-products-widget :cart="$cart" />
            </div>
        </div>
    </div>
@endsection
@section('footerjs')
    <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', function () {
            var submitButtons = document.querySelectorAll('.send_order');
            var formOrder = document.getElementById('order_confirm');
            submitButtons.forEach(function (elem) {
                elem.addEventListener('click', function (e) {
                    e.preventDefault();
                    elem.setAttribute('disabled', 'disabled');
                    elem.innerText = @json(__('store.order.sending'));
                    formOrder.submit();
                });
            }, true);
        });
    </script>
@endsection
