@extends('website.app')
@section('content')
    <x-website.partials.auth-page :title="__('message.password_forgot')" compact-title>
        @include('website.auth.form.password')

        <x-slot name="footer">
            <p class="m-0 text-center text-[15px]">
                <a class="font-semibold text-primary underline underline-offset-4" href="{{ route('login') }}">
                    <span aria-hidden="true">&larr;</span> {{ __('message.back_to_login') }}
                </a>
            </p>
        </x-slot>
    </x-website.partials.auth-page>
@endsection
