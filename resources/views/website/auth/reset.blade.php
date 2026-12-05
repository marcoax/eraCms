@extends('website.app')
@section('content')
    <x-website.partials.auth-page :title="__('message.new_password')" compact-title>
        @include('website.auth.form.reset')
    </x-website.partials.auth-page>
@endsection
