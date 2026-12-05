@if ($isDiscounted())
    <span class="line-total line-total--discounted">
        @if ($label)
            <span class="line-total__label text-accent font-semibold">{{ $label }}</span>
        @endif
        <s class="line-total__full text-gray-500" title="{{ __('price_rules.line_full_total') }}">{{ StoreHelper::formatPrice($fullTotal) }}</s>
        <span class="line-total__total">{{ StoreHelper::formatPrice($total) }}</span>
    </span>
@else
    {{ StoreHelper::formatPrice($total) }}
@endif
