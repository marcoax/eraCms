@extends('website.app')
@section('content')
    <div class="bg-page">
        <section class="home-container flex flex-col gap-3.5 pt-7 pb-6 md:pt-14 md:pb-8">
            <nav aria-label="Breadcrumb" class="news-breadcrumb">
                <a href="{{ url_locale('/') }}">{{ trans('website.home') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-primary">{{ $article->menu_title }}</span>
            </nav>
            <h1 class="home-title-hero">{{ $article->title }}</h1>
        </section>
        <x-eracms_store-shop-banner-component />
        <x-website.products.latest />
    </div>
@endsection
