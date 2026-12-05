@extends('website.app')
@section('content')
    <div class="page-generic">
        <x-website.partials.page-heading :article="$article" />
        <x-website.courses.index />
    </div>
@endsection
