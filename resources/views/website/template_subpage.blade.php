@inject('pages', 'App\Models\Article')
<?php $items = $pages::published()->get(); ?>
@extends('website.app')
@section('content')
    <div class="page-generic">
        <x-website.partials.page-heading :article="$article" />
        <x-website.partials.page-content-full-image :article="$article" />
        <x-website.partials.page-child :children="$article->children" />
        <x-website.page-blocks.lists :item="$article" />
        <div class="home-container">
            <x-website.widgets.sharer :item="$article" class="w-full" />
        </div>
    </div>
@endsection
