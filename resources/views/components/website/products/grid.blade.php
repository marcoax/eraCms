@props(['products', 'categories' => collect(), 'activeCategory' => null])
<section class="home-container pb-8 md:pb-14">
    @if ($categories->count() > 1 || $products->isNotEmpty())
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 md:mb-6 md:gap-4">
            @if ($categories->count() > 1)
                <nav aria-label="{{ trans('website.product.categories') }}" class="news-tag-filter">
                    @foreach ($categories as $category)
                        <a
                            href="{{ $category->getPermalink() }}"
                            @if ($activeCategory?->is($category)) aria-current="page" @endif
                            class="news-chip"
                        >
                            {{ $category->title }}
                        </a>
                    @endforeach
                </nav>
            @endif
            <span class="news-meta ml-auto">
                {{ trans_choice('website.product.products_count', $products->count(), ['count' => $products->count()]) }}
            </span>
        </div>
    @endif
    @if ($products->isNotEmpty())
        <div class="grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($products as $product)
                <x-website.products.item :product="$product" />
            @endforeach
        </div>
    @else
        <p class="rounded-card bg-surface p-6 text-center text-lg">{{ __('website.product.no_product_found') }}.</p>
    @endif
</section>
