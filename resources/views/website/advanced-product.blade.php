@use('App\eraCms\Domain\Website\Capability')
@extends('website.app')
@section('content')
    <div class="bg-page">
        <nav aria-label="Breadcrumb" class="news-breadcrumb home-container pt-2 pb-3 md:pt-8 md:pb-6">
            <a href="{{ $category->getPermalink() }}" class="py-1 md:hidden">← {{ $category->title }}</a>
            <a href="{{ $catalogUrl }}" class="hidden md:inline">{{ $catalogTitle }}</a>
            <span aria-hidden="true" class="hidden md:inline">/</span>
            <a href="{{ $category->getPermalink() }}" class="hidden md:inline">{{ $category->title }}</a>
            <span aria-hidden="true" class="hidden md:inline">/</span>
            <span class="hidden text-primary md:inline">{{ $product->title }}</span>
        </nav>
        <x-eracms_store-shop-banner-component />
        <section class="home-container pb-6 md:pb-10">
            <div class="product-page">
                <product-store-provider>
                    <product-card
                        :product="{{ Js::from(ProductManager::for($product)->getDetailedProductInformation(forStorefront: true)) }}"
                        :store-enabled="{{ Js::from($storeEnabled) }}"
                        :wishlist-enabled="{{ Js::from($wishlistEnabled) }}"
                    >
                        <template v-slot:price-rules>
                            <x-website.products.price-rules :product="$product" />
                        </template>
                    </product-card>
                </product-store-provider>
            </div>
        </section>
        @if (filled($product->description))
            <section class="home-container py-4 md:py-6">
                <div class="product-description-card">
                    <h2 class="eyebrow shrink-0 text-ink-600 md:w-[280px]">{{ trans('website.product.description') }}</h2>
                    <div class="product-description min-w-0 flex-1">{!! $product->description !!}</div>
                </div>
            </section>
        @endif
        @if ($relatedProducts->isNotEmpty())
            <section class="home-container pb-12 md:pb-24">
                <div class="mb-4 flex items-end justify-between gap-4 md:mb-6">
                    <h2 class="m-0 text-2xl font-semibold md:text-4xl md:tracking-[-.02em]">{{ trans('website.product.related') }}</h2>
                    <a href="{{ $category->getPermalink() }}" class="btn-see-all">{{ trans('website.product.see_category') }}</a>
                </div>
                <div class="grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4">
                    @foreach ($relatedProducts as $related)
                        <x-website.products.item :product="$related" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
