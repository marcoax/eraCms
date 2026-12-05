@extends('website.app')
@section('content')
    <div class="bg-page">
        <section class="home-container flex flex-wrap items-end justify-between gap-x-6 gap-y-4 pt-7 pb-6 md:pt-14 md:pb-12">
            <div>
                <nav aria-label="Breadcrumb" class="news-breadcrumb mb-3.5 md:mb-5">
                    <a href="{{ url_locale('/') }}">{{ trans('website.home') }}</a>
                    <span aria-hidden="true">/</span>
                    <span class="text-primary">{{ $article->title }}</span>
                </nav>
                <h1 class="home-title-hero">{{ $article->title }}</h1>
            </div>
            @if ($article->abstract)
                <p class="m-0 max-w-[460px] text-base leading-[1.55] text-ink-700 md:text-[17px] md:leading-[1.6]">{{ $article->abstract }}</p>
            @endif
        </section>
        <x-eracms_store-shop-banner-component />
        <x-website.categories.index />
    </div>
@endsection
