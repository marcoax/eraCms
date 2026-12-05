{{-- The language selector around a form: every locale's panel stays in the DOM, one is visible. --}}
<locale-tabs
    :locales="{{ json_encode($locales) }}"
    label="{{ trans('admin.label.locale') }}"
    heading="{{ $heading }}"
    description="{{ $description }}"
    @if ($seoStatuses ?? null)
        :seo-statuses="{{ json_encode($seoStatuses) }}"
    @endif
    @if ($initialLocale ?? null)
        model-value="{{ $initialLocale }}"
    @endif
>
    @if ($scopedSlot ?? false)
        <template v-slot="{ locale, selectLocale }">{!! $localeAware ?? '' !!}{!! $content !!}</template>
        @if ($actions ?? '')
            <template v-slot:actions="{ locale, selectLocale }">{!! $actions !!}</template>
        @endif
    @else
        {!! $content !!}
    @endif
</locale-tabs>
