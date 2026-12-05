@extends('website.app')
@section('content')
    <x-website.partials.auth-page :title="__('message.register')" wide>
        <x-slot name="description">{{ __('message.register_description') }}</x-slot>

        @include('website.auth.form.register', ['standalone' => true])

        <x-slot name="footer">
            <p class="m-0 text-center text-[15px] text-ink-750">
                {{ __('message.already_registered') }}
                <a class="font-semibold text-primary underline underline-offset-4" href="{{ route('login') }}">{{ __('message.sign_in') }}</a>
            </p>
        </x-slot>
    </x-website.partials.auth-page>
@endsection
