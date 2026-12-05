@extends('website.app')
@section('content')
    <div class="bg-page">
        <x-website.news.single :news="$news" :list-title="$article->title">
            <x-website.news.sidebar />
        </x-website.news.single>
    </div>
@endsection
