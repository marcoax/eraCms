@inject('pages', 'App\Models\Article')
<?php $items = $pages::published()->get(); ?>
@extends('website.app')
@section('content')
    <x-website.partials.page-hero :article="$article" />
    <x-website.partials.page-content-simple :article="$article" />
    <x-website.partials.page-child :children="$article->children" class="mt-0 pt-1 pb-1" />
    <x-website.page-blocks.lists :item="$article" />
    <section class="pt-0 pb-0">
        <div class="container">
            <x-website.widgets.sharer :item="$article" class="text-start" />
        </div>
    </section>
@endsection
