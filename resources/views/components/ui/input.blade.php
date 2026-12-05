@props(['fieldConfig'])
{{ $label ?? '' }}
<input
    {{ $attributes->merge(["class" => ""]) }}
    type="{{ $fieldConfig->get('type', 'text') }}"
    placeholder="{{ trans('admin.label.'.$fieldConfig->get('label')) }}"
/>
