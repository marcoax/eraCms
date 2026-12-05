@extends('admin.master')
@section('title', trans('admin.label.dashboard'))
@section('content')
    <main id="home-buttons" class="px-page pt-[18px] pb-[28px] md:pt-[28px] md:pb-[40px]">
        <h1 class="sr-only">{{ trans('admin.label.dashboard') }}</h1>
        <dashboard-component></dashboard-component>
    </main>
@endsection
