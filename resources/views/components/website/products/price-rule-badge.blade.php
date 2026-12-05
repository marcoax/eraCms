@if ($badge = $product->priceRuleBadge())
    <span class="catalog-badge {{ $product->on_sale ? 'top-11 md:top-14' : '' }} bg-surface-inverse" data-price-rule-badge>{{ $badge }}</span>
@endif
