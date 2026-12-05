@extends('website.app')
@section('content')
    <div class="bg-page">
        <section class="home-container flex flex-col gap-3.5 pt-6 pb-5 md:pt-14 md:pb-8">
            <nav aria-label="Breadcrumb" class="news-breadcrumb">
                <a href="{{ $catalogUrl }}" class="py-1 md:hidden">← {{ $catalogTitle }}</a>
                <a href="{{ url_locale('/') }}" class="hidden md:inline">{{ trans('website.home') }}</a>
                <span aria-hidden="true" class="hidden md:inline">/</span>
                <a href="{{ $catalogUrl }}" class="hidden md:inline">{{ $catalogTitle }}</a>
                <span aria-hidden="true" class="hidden md:inline">/</span>
                <span class="hidden text-primary md:inline">{{ $category->title }}</span>
            </nav>
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3.5">
                <h1 class="home-title-hero text-[44px] md:text-[80px]">{{ $category->title }}</h1>
                @if ($categoryExcerpt !== '')
                    <p class="m-0 max-w-[460px] text-[15px] leading-[1.55] text-ink-700 md:text-[17px] md:leading-[1.6]">{{ $categoryExcerpt }}</p>
                @endif
            </div>
        </section>
        <x-eracms_store-shop-banner-component />
        <x-website.products.grid :products="$products" :categories="$categories" :active-category="$category" />
    </div>
@endsection
