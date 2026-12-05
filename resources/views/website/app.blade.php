@inject('pages', 'App\Models\Article')
<!doctype html>
<html lang="{{ LaravelLocalization::getCurrentLocale() }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="author" content="" />
    <meta name="google-site-verification" content="{{ EraFeatures::getSetting('GA_SITE_VERIFICATION') }}" />
    <meta name="theme-color" content="{{ EraFeatures::getSetting('THEME_COLOR') }}" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    {{-- Meta SEO --}}
    {!! SEO::generate() !!}
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Doto:wght@600..800&family=Inter:wght@300..700&family=Space+Mono:wght@400;700&display=swap"
        rel="stylesheet"
    />
    @vite(['resources/js/website/vendor.js', 'resources/css/website/app.css', 'resources/sass/website/app.scss'])

    <style>
        body,
        html {
            width: 100%;
            height: 100%;
        }
    </style>
    @include('website.partials.widgets_mobile_app')
    {{-- Google analytics tracking code --}}
    @include('website.partials.widgets_ga')
    {{-- Google recaptcha code --}}
    @include('website.partials.widgets_captcha')
    {{-- Iubenda banner code --}}
    @if (EraFeatures::hasIubenda(get_locale()))
        @include('website.partials.iubenda_banner')
    @endif
</head>
<body class="{{ $article->slug ??'' }} {{ NavigationMenu::type()->value }} ">
    <x-impersonation-banner />
    @if ($article ?? '')
        <x-website.slider.ken-burns :article="$article" />
    @endif
    <div id="app">
        {{-- Navbar --}}
        <x-website.partials.navbar :article="$article ?? null" />
        {{-- Page content --}}
        @yield('content')
        {{-- Footer --}}
        <x-website.partials.footer />
        <x-website.widgets.modal-promo class="modal-lg modal_advert" />
    </div>
    {{-- default js to show in all pages --}}
    <script type="text/javascript">
        var urlAjaxHandler = "{{ url_locale('/') }}";
        var _LANG = "{{ get_locale() }}";
        var _WEBSITE_NAME = "{!! config('eraCms.website.option.app.name')!!}";
        var imageScroll = "{!! asset(config('eraCms.admin.path.assets').'website/images/up.png') !!}";
        @if (StoreFeatures::isStoreEnabled())
            window.StoreConfig = {
            decimals: {{config('eraCms.store.formatting.decimals')}},
            decimal_separator: '{{config('eraCms.store.formatting.decimal_separator')}}',
            thousands_separator: '{{config('eraCms.store.formatting.thousands_separator')}}',
            prepend_currency: {{config('eraCms.store.formatting.prepend_currency')}},
            append_currency: {{config('eraCms.store.formatting.append_currency')}},
            currency_symbol: '{{config('eraCms.store.currency_symbol')}}',
            currency: '{{config('eraCms.store.currency')}}',
            wishlist: '{{config('eraCms.store.wishlist.enabled')}}'
        };
        @endif
    </script>
    @vite(['resources/js/website/eraCms.js', 'resources/js/website/support.js', 'resources/js/website/app.js'])
    <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', function () {
            App.init();
            try {
                GLightbox({ selector: 'a.lightbox' });
            } catch (e) {
                console.error('GLightbox init error:', e);
            }
        });
    </script>

    {{-- Iubenda policies or the fallback cookie widget --}}
    @include('website.partials.privacy_scripts')
    @stack('scripts')
    @yield('footerjs')
</body>
</html>
