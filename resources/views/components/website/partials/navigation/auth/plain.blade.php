{{-- Login, or the dashboard once signed in, as a pill; the caller picks its style through `class`. --}}
@if (EraFeatures::hasReservedArea())
    @if (! Auth::guard()->check())
        <a {{ $attributes->class('nav-pill') }} href="{{ url_locale('users/login') }}">{{ trans('auth.login') }}</a>
    @else
        <a {{ $attributes->class('nav-pill') }} href="{{ url_locale('users/dashboard') }}">
            <x-ui.icon name="user" /> {{ trans('auth.profile') }}
        </a>
    @endif
@endif
