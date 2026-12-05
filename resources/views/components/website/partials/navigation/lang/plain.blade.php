@props(['article' => null])
{{-- Every locale, the current one marked with aria-current; `nav-lang` or `nav-lang-pills` sets the look. --}}
<div {{ $attributes->class('flex items-center') }}>
    @foreach (LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
        @if (LaravelLocalization::getCurrentLocale() == $localeCode)
            <span class="nav-lang-item" aria-current="true" lang="{{ $localeCode }}" title="{{ $properties['native'] }}">{{ $localeCode }}</span>
        @elseif ($article && ! $article->ignore_slug_translation)
            <a
                class="nav-lang-item"
                hreflang="{{ $localeCode }}"
                title="{{ $properties['native'] }}"
                href="{{ LaravelLocalization::getLocalizedURL($localeCode, $article->getPermalink($localeCode)) }}"
            >{{ $localeCode }}</a>
        @else
            <a
                class="nav-lang-item"
                hreflang="{{ $localeCode }}"
                title="{{ $properties['native'] }}"
                href="{{ LaravelLocalization::getLocalizedURL($localeCode) }}"
            >{{ $localeCode }}</a>
        @endif
    @endforeach
</div>
