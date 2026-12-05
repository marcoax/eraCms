{{-- The Placeholder Content warning of the seo half: bound to the selector's locale, or fixed to the default one. --}}
<seo-placeholder-notice
    @if ($localeBinding) :locale="{{ $localeBinding }}" @else locale="{{ config('app.locale') }}" @endif
    :placeholder-locales="{{ json_encode($placeholderLocales) }}"
></seo-placeholder-notice>
