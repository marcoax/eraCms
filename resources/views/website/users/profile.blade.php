@extends('website.app')
@section('content')
    <x-website.users.reserved-area
        :title="$article->title ?? __('users.profile.title')"
        current="profile"
    >
        <div class="auth-page grid gap-3 md:gap-4">
            <x-website.users.validation-success />
            <x-website.users.update-profile />
            <x-website.users.update-password />
        </div>
    </x-website.users.reserved-area>
@endsection
