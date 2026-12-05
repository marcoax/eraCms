<details class="checkout-summary" id="checkoutSummary">
    <summary class="checkout-summary__head">
        <span class="checkout-summary__title">{{ __('store.order.title') }}<span class="md:hidden"> · {{ $itemQuantity }} {{ __('store.cart.number_of_items') }}</span></span>
        <span class="checkout-summary__total">{{ StoreHelper::formatPrice($quote->total) }}</span>
    </summary>
    <div class="cart-summary-card">
        <details class="cart-summary-detail">
            <summary class="checkout-summary__toggle">{{ __('store.cart.show_detail') }}</summary>
            <div class="checkout-summary__items">
                @foreach ($items as $item)
                    <div class="checkout-summary__item">
                        <img src="{{ $item->image_thumb_url }}" alt="{{ $item->display_label }}" width="56" height="56" loading="lazy" />
                        <div class="min-w-0">
                            <span class="checkout-summary__name">{{ $item->display_label }}</span>
                            <div class="checkout-summary__meta">
                                <x-eracms_store-product-display-price :product="$item" :type="'product-price'" />
                                <span>x {{ $item->quantity }}</span>
                                <span class="ms-auto font-bold text-primary">
                                    <x-eracms_store-line-total
                                        :full-total="$item->fullTotal()"
                                        :total="$reductions->lineTotalFor($item)"
                                        :label="$reductions->ruleForCartItem($item)?->reduction_label"
                                    />
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </details>
        <div class="flex flex-col gap-3">
            <div class="cart-summary-line cart-product-total">
                <span class="label">{{ __('store.order.products_cost') }}</span>
                <span class="value">{{ StoreHelper::formatPrice($quote->products) }}</span>
            </div>
            @if ($cart->discount_code)
                <div class="cart-summary-line cart-discount">
                    <span class="label">{{ __('store.order.discount.title') }}<br /><strong>{{ $cart->discount_label }}</strong></span>
                    <span class="value">
                        @if ($quote->discount)
                            {{ StoreHelper::formatPrice($quote->discount) }}<br />
                        @endif
                        <coupon-component remove-only></coupon-component>
                    </span>
                </div>
            @endif
            @if ($quote->shipping !== null || $quote->shippingRefusal !== null)
                <div class="cart-summary-line cart-ship">
                    <span class="label">{{ __('store.order.shipping_cost') }}</span>
                    <span class="value">@if ($quote->shippingRefusal !== null)
                            {{ __('store.alerts.shipping_method_unavailable', ['ERROR' => $quote->shippingRefusal]) }}
                        @else
                            <x-eracms_store-shipping-cost-label :amount="$quote->shipping" />
                        @endif</span>
                </div>
            @endif
            @if ($quote->paymentFee)
                <div class="cart-summary-line cart-payment-fee">
                    <span class="label">{{ optional($cart->payment_method)->title }}</span>
                    <span class="value">{{ StoreHelper::formatPrice($quote->paymentFee) }}</span>
                </div>
            @endif
            @if ($quote->tax === null || $quote->tax)
                <div class="cart-summary-line cart-payment-fee">
                    <span class="label">{{ __('store.order.tax_amount') }}</span>
                    <span class="value">{{ $quote->tax === null ? __('store.order.tax_next_step') : StoreHelper::formatPrice($quote->tax) }}</span>
                </div>
            @endif
        </div>
        <div class="cart-summary-totals">
            <div class="cart-summary-line cart-total">
                <span class="label">{{ __('store.cart.total') }}&nbsp;({{ __('store.cart.with_tax') }})</span>
                <span class="value">{{ StoreHelper::formatPrice($quote->total) }}</span>
            </div>
        </div>
    </div>
</details>
<coupon-component></coupon-component>
