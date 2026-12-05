@extends('website.app')
@section('content')
    <div class="page-generic">
        <x-website.partials.page-heading :article="$article">{!! $article->description !!}</x-website.partials.page-heading>
        <x-website.ui.accordion :items="$faqs" />
    </div>
@endsection
