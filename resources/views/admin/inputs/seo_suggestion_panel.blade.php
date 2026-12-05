{{-- The SEO Suggestion panel of the seo half: bound to the selector's locale, or fixed to the default one. --}}
<seo-suggestion-panel
    @if ($localeBinding) :locale="{{ $localeBinding }}" @else locale="{{ config('app.locale') }}" @endif
    :panel="{{ json_encode($panel) }}"
></seo-suggestion-panel>
