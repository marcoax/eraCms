@extends('website.app')
@section('content')
    <x-website.partials.auth-page :title="$article?->title ?: __('message.sign_in')">
        @include('website.auth.form.login', ['standalone' => true])

        @unless (isset($with_register))
            <x-slot name="footer">
                <div class="flex flex-col gap-3.5 rounded-[20px] bg-surface-inverse p-5 text-surface-inverse-foreground md:flex-row md:items-center md:justify-between md:rounded-3xl md:px-7 md:py-6">
                    <p class="m-0">{{ __('message.not_registered') }}</p>
                    <a class="auth-page-secondary rounded-pill bg-surface px-6 py-3.5 text-center font-semibold text-primary" href="{{ url_locale('/register') }}">
                        {{ __('message.register') }}
                    </a>
                </div>
            </x-slot>
        @endunless
    </x-website.partials.auth-page>
@endsection
