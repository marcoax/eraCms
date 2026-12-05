@extends('admin.master')
@section('title', \App\View\Components\Admin\Ui\ActionBar::nameOf($article).' · '.$sectionConfig->label())
@section('content')
    <div class="px-4 py-4">
        <h1>Example view "{{ $article->title }}"</h1>
    </div>

@endsection
