@if ($tiers = $product->quantityTierLabels())
    <ul class="product-page-price-rules">
        @foreach ($tiers as $tier)
            <li>{{ $tier }}</li>
        @endforeach
    </ul>
@elseif ($badge = $product->priceRuleBadge())
    <div>
        <span class="inline-block rounded-pill bg-surface-inverse px-3 py-1.5 font-mono text-xs text-white" data-price-rule-badge>{{ $badge }}</span>
    </div>
@endif
