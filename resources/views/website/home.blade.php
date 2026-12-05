@inject('pages', 'App\Models\Article')
<?php $items = $pages::published()->get(); ?>
@extends('website.app')
@section('content')
    {{-- Header --}}
    <x-website.slider.swiper :article="$article" />
    <section class="home-section mx-auto max-w-[880px] px-6 py-16 text-center lg:pt-22 lg:pb-18">
        <div class="flex flex-col items-center gap-3.5 md:gap-5">
            @if ($article->subtitle)
                <p class="eyebrow text-accent md:text-[13px]">[ {{ $article->subtitle }} ]</p>
            @endif
            <h2 class="home-title-display">{{ $article->title }}</h2>
            <div class="max-w-[680px] text-base leading-relaxed text-ink-750 md:text-[19px]">{!! $article->description !!}</div>
        </div>
    </section>
    <section class="home-section">
        <div class="home-container">
            <x-website.widgets.metrics />
        </div>
    </section>
    <x-website.partials.page-block :item="$article->blockById(2)" class="tags" />
    <x-website.partials.page-block :item="$article->blockById(19)" class="home-video" />
    <x-website.carousels.product-carousel :item="$items->find(13)" />
    <x-website.home.about :item="$items->find(2)" class="home_about" />
    <x-website.partials.call-to-action-banner :article-id="26" />
@endsection
