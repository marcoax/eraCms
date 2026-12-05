@if (EraFeatures::hasIubenda(get_locale()))
    {{-- Iubenda code --}}
    @include('website.partials.iubenda_policies')
@else
    {{-- Cookie widget --}}
    @include('website.partials.widgets_cookie')
@endif
