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
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono&display=swap" rel="stylesheet" />
    @vite('resources/css/website/app.css')
</head>
<body class="m-0 bg-surface-inverse">
    <main
        class="coming-soon"
        style="background-image: url('{{ $backgroundUrl }}')"
    >
        <div class="coming-soon-content">
            <img
                class="max-h-32 w-auto max-w-[min(100%,24rem)] object-contain brightness-0 invert"
                src="{{ $logoUrl }}"
                alt="{{ $siteName }}"
            />
            <h1 class="coming-soon-label">{{ __('website.coming_soon') }}</h1>
        </div>
        <p class="coming-soon-copyright">&copy; {{ date('Y') }} {{ $legalName }}</p>
    </main>
</body>
</html>
