@extends('website.app')
@section('content')
    <div class="page-generic">
        <x-website.partials.page-heading :article="$article" />
        <x-website.partials.page-article :article="$article">
            <x-slot name="aside">
                <x-website.media.document-list :item="$article">
                    <x-slot name="title">
                        <p class="eyebrow pb-3 text-ink-600">Document list Title</p>
                    </x-slot>
                </x-website.media.document-list>
            </x-slot>
        </x-website.partials.page-article>
        <x-website.page-blocks.lists :item="$article" />
        <x-website.media.thumbnail :item="$article" class="page-section">
            <x-slot name="title">
                <p class="eyebrow pb-5 text-ink-600">Thumbnail Title</p>
            </x-slot>
        </x-website.media.thumbnail>
        <div class="home-container">
            <x-website.widgets.sharer :item="$article" class="w-full" />
        </div>
    </div>
@endsection
