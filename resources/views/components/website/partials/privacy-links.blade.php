@props(['getPrivacyPermalink'])

@php($iubendaCode = EraFeatures::getIubendaCode(get_locale()))
@if (EraFeatures::hasIubenda(get_locale()))
    <a
        href="https://www.iubenda.com/privacy-policy/{{ $iubendaCode }}"
        class="iubenda-nostyle no-brand iubenda-noiframe iubenda-embed hover:text-accent"
        title="{{ trans('website.privacy') }}"
    >
        {{ trans('website.privacy') }}
    </a>
    |
    <a
        href="https://www.iubenda.com/privacy-policy/{{ $iubendaCode }}/cookie-policy"
        class="iubenda-nostyle no-brand iubenda-noiframe iubenda-embed hover:text-accent"
        title="{{ trans('website.cookie') }}"
    >
        {{ trans('website.cookie') }}
    </a>
@else
    <a
        href="{{ $getPrivacyPermalink(3) }}"
        target="_blank"
        title="{{ trans('website.privacy') }}"
        class="hover:text-accent"
    >
        {{ trans('website.privacy') }}
    </a>
    |
    <a
        href="{{ $getPrivacyPermalink(20) }}"
        target="_blank"
        title="{{ trans('website.cookie') }}"
        class="hover:text-accent"
    >
        {{ trans('website.cookie') }}
    </a>
@endif
