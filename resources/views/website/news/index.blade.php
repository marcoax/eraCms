@extends('website.app')
@section('content')
    <div class="bg-page">
        <section class="home-container flex flex-wrap items-end justify-between gap-6 pt-7 pb-5 md:pt-14 md:pb-10">
            <div>
                <nav aria-label="Breadcrumb" class="news-breadcrumb mb-3.5 md:mb-5">
                    <a href="{{ url_locale('/') }}">{{ trans('website.home') }}</a>
                    <span aria-hidden="true">/</span>
                    @if ($tag)
                        <a href="{{ $article->getPermalink() }}">{{ $article->title }}</a>
                        <span aria-hidden="true">/</span>
                        <span class="text-primary">{{ $tag }}</span>
                    @else
                        <span class="text-primary">{{ $article->title }}</span>
                    @endif
                </nav>
                <h1 class="home-title-hero">{{ $article->title }}</h1>
            </div>
            <x-website.news.tags :active="$tag" />
        </section>
        <x-website.news.index :news="$news" :tag="$tag" />
    </div>
@endsection
