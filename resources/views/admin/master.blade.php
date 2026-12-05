<!doctype html>
<html lang="{{ LaravelLocalization::getCurrentLocale() }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="author" content="" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <title>@hasSection('title')@yield('title') · @endif{{ config('eraCms.admin.option.title') }}</title>

    <link rel="icon" href="{{ asset('/favicon.ico') }}" type="any" sizes="20x20" />
    @include('admin.common.head-theme')

    <link rel="stylesheet" href="//cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.1/cropper.min.css" />

    @vite(['resources/css/admin/app.css', 'resources/js/admin/cms-vendor.js'])

    <script type="text/javascript">
        // init some global variable
        var _ADMIN_SERVER_PATH = "{{ url(admin_resolve_path()) }}";
        var _LOCALE = "{{ app()->getLocale() }}";
        var _CURMODEL = "{{ (isset($sectionConfig) ? $sectionConfig->modelName() : "" ) }}";
        var _CURSECTION = "{{ (isset($sectionConfig) ? $sectionConfig->section : "" ) }}";
    </script>
</head>

<body class="overflow-x-hidden {{ Auth::guard('admin')->check() ? '' : 'login' }}">
    <x-impersonation-banner />
    <div id="app" v-cloak>
        @if (Auth::guard('admin')->check())
            <div class="lg:grid lg:grid-cols-[auto_minmax(0,1fr)]">
                @include('admin.common.sidebar')
                <div class="flex min-w-0 flex-col">
                    @include('admin.common.navbar')
                    @yield('content')
                </div>
            </div>
            {{-- The navbar "Profile" link opens the own record here, on every page, beside the page's own modal. --}}
            <the-modal-view
                name="profile"
                standby
                :config="{{ json_encode((new App\eraCms\Admin\Helpers\AdminModalDataMapper(new App\Models\AdminUser))->mapper()) }}"
                :modal-config="{{ json_encode(App\eraCms\Domain\Admin\AdminSectionConfig::forSection('adminusers')->forModal()) }}"
            >
            </the-modal-view>
        @else
            @yield('content')
        @endif
    </div>
    <script src="//cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.1/cropper.min.js" charset="utf-8"></script>
    <script src="{{ asset(config('eraCms.admin.path.plugins').'tinymce/tinymce.min.js') }}"></script>

    @vite(['resources/js/admin/cms-app.js'])

    @yield('footerjs')
</body>
</html>
