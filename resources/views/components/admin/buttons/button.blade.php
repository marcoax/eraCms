@props(['icon', 'type', 'title' => '', 'label', 'record' => null])
@php
    $actionName = $title ? trans($title) : trans('admin.label.'.$type);
    $accessibleName = $record !== null ? trans('admin.list.record_action', ['action' => $actionName, 'record' => $record]) : ($title ? $actionName : null);
@endphp
@if ($title)
    <admin-tooltip text="{{ trans($title) }}">
@endif
<a
    {{ $attributes->merge(['class' => 'btn']) }}
    @if ($accessibleName)
        aria-label="{{ $accessibleName }}"
    @endif
    data-role="{{ $type }}-item"
>
    <x-ui.icon :name="$icon??$type" />
    @if (config('eraCms.admin.option.list.show-labels'))
        {!! trans('admin.label.'.$type) !!}
    @endif
    @isset($label)
        <span class="max-md:sr-only">{{ $label }}</span>
    @endisset
</a>
@if ($title)
    </admin-tooltip>
@endif
