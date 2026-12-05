@if ($payment_method->hasFee())
    <span id="payment_fee_{{ $payment_method->id }}" class="checkout-option__price">
        + {{ StoreHelper::formatPrice($payment_method->fee) }}
    </span>
    @if ($payment_method->note)
        <span class="checkout-option__note">{!! $payment_method->note !!}</span>
    @endif
@endif
