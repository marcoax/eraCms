<seo-search-preview
    :preview="{{ json_encode($preview) }}"
    @if ($localeBinding) :locale="{{ $localeBinding }}" @else locale="{{ config('app.locale') }}" @endif
></seo-search-preview>
