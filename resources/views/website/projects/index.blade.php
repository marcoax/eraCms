@extends('website.app')
@section('content')
    <div class="page-generic">
        <x-website.partials.page-heading :article="$article" />
        <x-website.masonry.index class="projext" :items="$projects" :categories="$tags" />
    </div>
@endsection
