<a href="{{ $product->getPermalink() }}" aria-labelledby="product-title-{{ $product->getKey() }}" class="catalog-card catalog-product group">
    <div class="relative">
        @if ($imageUrl)
            <img
                class="catalog-card__image"
                loading="lazy"
                src="{{ $imageUrl }}"
                @if ($imageSrcset)
                    srcset="{{ $imageSrcset }}"
                    sizes="auto, (min-width: 1280px) 286px, (min-width: 1024px) calc((100vw - 176px) / 3), (min-width: 768px) calc((100vw - 128px) / 2), calc((100vw - 76px) / 2)"
                @endif
                alt=""
            />
        @else
            <span class="catalog-card__image dots block" aria-hidden="true"></span>
        @endif
        <x-website.products.on-sale-badge :product="$product" />
        <x-website.products.price-rule-badge :product="$product" />
    </div>
    <div class="flex flex-col gap-1 px-1 pb-1 md:gap-2 md:px-1.5 md:pb-1.5">
        @if ($product->code)
            <span class="font-mono text-[11px] text-ink-600">{{ trans('store.product.sku') }} {{ $product->code }}</span>
        @endif
        <h3 id="product-title-{{ $product->getKey() }}" class="catalog-card__title">{{ $product->title }}</h3>
        @if (StoreFeatures::showPrice())
            <div class="mt-0.5 flex items-center justify-between gap-2 md:mt-1">
                <span class="catalog-price font-mono text-sm font-bold md:text-base">
                    <x-eracms_store-product-display-price :product="$product" :type="'catalog'" />
                </span>
                <span class="catalog-card__go" aria-hidden="true">→</span>
            </div>
        @endif
    </div>
</a>
