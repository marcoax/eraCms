@inject('pages', 'App\Models\Article')
<?php $items = $pages::published()->get(); ?>
@extends('website.app')
@section('content')
    <div class="page-generic">
        <x-website.partials.page-heading
            :article="$project"
            :current="$project->plainTitle()"
            :crumbs="[['label' => $article->plainTitle(), 'url' => $article->getPermalink()]]"
        />
        <x-website.partials.page-article :article="$project" />
        @if ($neighbours)
            <x-website.ui.single-pagination :next="$neighbours['next']" :prev="$neighbours['previous']" />
        @endif
    </div>
@endsection
