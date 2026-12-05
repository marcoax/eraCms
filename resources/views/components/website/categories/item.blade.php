@if ($featured)
    <a href="{{ $category->getPermalink() }}" aria-labelledby="category-title-{{ $category->getKey() }}" class="catalog-featured group">
        @if ($imageUrl)
            <img class="catalog-featured__image" src="{{ $imageUrl }}" alt="" />
        @else
            <span class="catalog-featured__image dots" aria-hidden="true"></span>
        @endif
        <div class="catalog-featured__body">
            <span class="eyebrow text-ink-300">{{ $meta }}</span>
            <div class="flex flex-col gap-3 md:gap-4">
                <h2 id="category-title-{{ $category->getKey() }}" class="home-title-display-sm md:text-[56px]">{{ $category->title }}</h2>
                @if ($excerpt !== '')
                    <span class="text-[15px] leading-[1.55] text-ink-200 md:text-[17px] md:leading-[1.6]">{{ $excerpt }}</span>
                @endif
            </div>
            <span class="btn-pill btn-pill-light w-full self-start md:w-auto">{{ trans('website.product.see_all_products') }}</span>
        </div>
    </a>
@else
    <a href="{{ $category->getPermalink() }}" aria-labelledby="category-title-{{ $category->getKey() }}" class="catalog-card group md:gap-4">
        @if ($imageUrl)
            <img class="catalog-card__image catalog-card__image-wide" loading="lazy" src="{{ $imageUrl }}" alt="" />
        @else
            <span class="catalog-card__image catalog-card__image-wide dots" aria-hidden="true"></span>
        @endif
        <div class="flex flex-col gap-1 px-1 pb-1.5 md:gap-2.5 md:px-2 md:pb-2">
            <span class="news-meta">{{ $meta }}</span>
            <h3 id="category-title-{{ $category->getKey() }}" class="catalog-card__title md:text-2xl">{{ $category->title }}</h3>
            @if ($excerpt !== '')
                <span class="hidden text-[15px] leading-normal text-ink-700 md:block">{{ $excerpt }}</span>
            @endif
            <span class="mt-1.5 hidden items-center gap-2 font-mono text-xs uppercase md:flex">
                {{ trans('website.see_all') }} <span aria-hidden="true">→</span>
            </span>
        </div>
    </a>
@endif
