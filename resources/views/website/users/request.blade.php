@extends('website.app')
@section('content')
    <main>
        <x-website.partials.page-heading :article="$article" :current="$article->menu_title ?: $article->plainTitle()" />
        <section class="page-section">
            <div class="home-container">
                <p class="page-prose m-0 max-w-[70ch] whitespace-pre-line">{{ $article->description }}</p>
            </div>
        </section>
    </main>
@endsection
