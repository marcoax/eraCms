<a class="navbar-brand" href="{{ url_locale('/') }}">
    <img
        id="logo"
        src="{{ asset(config('eraCms.admin.path.assets').'/website/images/logo.svg') }}"
        alt="{{ config('eraCms.website.option.app.name') }}"
        class="h-(--navbar-height-logo-mobile) w-auto max-w-full lg:h-(--navbar-height-logo)"
    />
    <img
        id="logo_bianco"
        src="{{ asset(config('eraCms.admin.path.assets').'/website/images/logo-white.svg') }}"
        alt="{{ config('eraCms.website.option.app.name') }}"
        class="h-(--navbar-height-logo-mobile) w-auto max-w-full lg:h-(--navbar-height-logo)"
    />
</a>
