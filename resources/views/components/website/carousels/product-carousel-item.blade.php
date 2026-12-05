<div class="swiper-slide swiper-slide-product">
    <a
        href="{{ $item->getPermalink() }}"
        class="flex h-full flex-col gap-3 rounded-[20px] bg-surface p-3 text-primary no-underline hover:text-accent md:gap-3.5 md:rounded-card md:p-4"
    >
        <img
            src="{{ era_image_url($item->image, ['w' => 600, 'h' => 600, 'c' => 'cover', 'q' => 70], 'products') }}"
            alt="{{ $item->title }}"
            class="dots aspect-square w-full rounded-[14px] object-cover md:rounded-2xl"
        />
        <div class="flex items-baseline justify-between gap-2 px-1 pb-1 md:px-1.5 md:pb-1.5">
            <span class="text-[15px] font-semibold md:text-[17px]">{{ $item->title }}</span>
            @if (StoreFeatures::showPrice())
                <span class="shrink-0 font-mono text-[13px] text-ink-700 md:text-sm">
                    <x-eracms_store-product-display-price :product="$item" :type="'card'" />
                </span>
            @endif
        </div>
    </a>
</div>
