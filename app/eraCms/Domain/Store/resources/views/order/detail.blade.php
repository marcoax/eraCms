@extends('website.app')
@section('content')
    <x-website.users.reserved-area
        :title="__('store.order.order').' #'.$order->reference"
        current="orders"
        :show-orders="true"
        :back-url="url_locale(route('user.dashboard'))"
        :back-label="__('store.dashboard.orders')"
    >
        <div class="reserved-order-detail">
            <div class="reserved-order-block grid grid-cols-2 items-center gap-4 md:flex md:flex-wrap md:gap-x-12 md:gap-y-4 md:px-7">
                <p class="grid gap-1">
                    <span class="reserved-order-label">{{ __('store.order.number') }}</span>
                    <span class="reserved-order-mono font-bold">{{ $order->reference }}</span>
                </p>
                <p class="grid gap-1">
                    <span class="reserved-order-label">{{ __('store.order.date') }}</span>
                    <span>{{ $order->created_at->format('d-m-Y') }}</span>
                </p>
                <p class="grid gap-1">
                    <span class="reserved-order-label">{{ __('store.dashboard.table.total') }}</span>
                    <span class="reserved-order-mono font-bold">{{ StoreHelper::formatPrice($order->total_cost) }}</span>
                </p>
                @if ($order->payment)
                    <span @class([
                        'reserved-order-status md:ml-auto',
                        'bg-feedback-success text-feedback-success-foreground' => $order->payment->is_paid,
                        'bg-feedback-pending text-feedback-pending-foreground' => ! $order->payment->is_paid,
                    ])>
                        {{ $order->payment->is_paid ? __('store.payment.paid') : __('store.payment.unpaid') }}
                    </span>
                @endif
            </div>

            <div class="reserved-order-block reserved-order-columns">
                <div>
                    <h2 class="reserved-order-label">{{ __('store.order.shipping') }}</h2>
                    <p class="reserved-order-value">{!! strip_tags($order->shipping_formatted_address, '<br>') !!}</p>
                </div>
                <div>
                    <h2 class="reserved-order-label">{{ __('store.order.billing') }}</h2>
                    <p class="reserved-order-value">{!! strip_tags($order->billing_formatted_address, '<br>') !!}</p>
                </div>
                <div>
                    <h2 class="reserved-order-label">{{ __('store.payment.method') }}</h2>
                    <p class="reserved-order-value">
                        {{ $order->payment_method_display }}
                        @if ($order->payment)
                            · {{ $order->payment->is_paid ? __('store.payment.paid') : __('store.payment.unpaid') }}
                            @if ($order->payment->transaction)
                                <br>{{ __('admin.label.payment_transaction') }}: {{ $order->payment->transaction }}
                            @endif
                        @endif
                    </p>
                </div>
                @if ($order->shipping_method)
                    <div>
                        <h2 class="reserved-order-label">{{ __('store.shipping.method') }}</h2>
                        <p class="reserved-order-value">
                            {{ $order->shipping_method }}
                            @if ($order->shipping_notes)
                                <br>{{ __('store.shipping.notes') }}: {{ $order->shipping_notes }}
                            @endif
                        </p>
                    </div>
                @endif
            </div>

            @if ($order->notes)
                <div class="reserved-order-block md:flex md:items-baseline md:gap-6 md:px-7">
                    <h2 class="reserved-order-label">{{ __('store.cart.notes') }}</h2>
                    <p class="reserved-order-value mt-2 text-ink-750 md:mt-0">{{ $order->notes }}</p>
                </div>
            @endif

            <div class="reserved-order-block md:p-7">
                <h2 class="mb-2 font-sans text-xl font-semibold text-primary md:mb-4 md:text-2xl">{{ __('store.dashboard.table.products') }}</h2>
                <div class="reserved-order-items-head" aria-hidden="true">
                    <span>{{ __('store.cart.table.name') }}</span>
                    <span class="text-center">#</span>
                    <span class="text-right">{{ __('store.cart.table.price') }}</span>
                    <span class="text-right">{{ __('store.cart.table.total') }}</span>
                </div>
                <ul class="reserved-order-items">
                    @foreach ($order->order_items as $item)
                        <li>
                            <span class="grid min-w-0 gap-1">
                                <span class="font-semibold break-words">{{ $item->product_description }}</span>
                                <span class="reserved-order-mono text-xs text-ink-600 md:hidden">
                                    {{ $item->quantity }} × {{ StoreHelper::formatPrice($item->price) }}
                                </span>
                            </span>
                            <span class="reserved-order-mono hidden text-center md:block">{{ $item->quantity }}</span>
                            <span class="reserved-order-mono hidden text-right md:block">{{ StoreHelper::formatPrice($item->price) }}</span>
                            <span class="reserved-order-mono text-right text-sm font-bold md:text-base">
                                <x-eracms_store-line-total
                                    :full-total="$item->full_total"
                                    :total="$item->total_price"
                                    :label="$item->reduction_label"
                                />
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="reserved-order-block md:p-7">
                <dl class="reserved-order-totals m-0">
                    <div>
                        <dt class="text-ink-700">{{ __('store.order.products_cost') }}</dt>
                        <dd class="reserved-order-mono m-0">{{ StoreHelper::formatPrice($order->products_cost) }}</dd>
                    </div>
                    @if ($order->discount_amount > 0)
                        <div>
                            <dt class="text-ink-700">{!! $order->getDiscountLabel() !!}</dt>
                            <dd class="reserved-order-mono m-0 text-accent">−{{ StoreHelper::formatPrice($order->discount_amount) }}</dd>
                        </div>
                    @endif
                    @if ($order->shipping_method_id > 0)
                        <div>
                            <dt class="text-ink-700">{{ __('store.order.shipping_cost') }}</dt>
                            <dd class="reserved-order-mono m-0"><x-eracms_store-shipping-cost-label :amount="$order->shipping_cost" /></dd>
                        </div>
                    @endif
                    @if ($order->payment_fee > 0)
                        <div>
                            <dt class="text-ink-700">{{ $order->payment_method_display }}</dt>
                            <dd class="reserved-order-mono m-0">{{ StoreHelper::formatPrice($order->payment_fee) }}</dd>
                        </div>
                    @endif
                    @if ($order->vat_cost > 0)
                        <div>
                            <dt class="text-ink-700">{{ __('store.order.tax_amount') }}</dt>
                            <dd class="reserved-order-mono m-0">{{ StoreHelper::formatPrice($order->vat_cost) }}</dd>
                        </div>
                    @endif
                    <div class="items-baseline border-t border-ink-150 pt-3">
                        <dt class="font-semibold">
                            {{ __('store.cart.total') }}
                            <span class="text-[13px] font-normal text-ink-600">({{ __('store.cart.with_tax') }})</span>
                        </dt>
                        <dd class="m-0 font-display text-[28px] leading-none font-extrabold md:text-[34px]">{{ StoreHelper::formatPrice($order->total_cost) }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </x-website.users.reserved-area>
@endsection
