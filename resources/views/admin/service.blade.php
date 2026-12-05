<!doctype html>
<html lang="{{ LaravelLocalization::getCurrentLocale() }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="author" content="" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ config('eraCms.admin.option.title') }}</title>
    @include('admin.common.head-theme')
    @vite(['resources/css/admin/app.css', 'resources/js/admin/auth.js'])
</head>
<body class="login bg-[radial-gradient(ellipse_at_top,var(--card),var(--background)_65%,color-mix(in_srgb,var(--accent)_12%,var(--background)))]">
    <div id="app">
        @yield('content')
    </div>
    @yield('footerjs')
</body>
</html>
