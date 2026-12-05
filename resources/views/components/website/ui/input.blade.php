@props([
    'type' => 'text',
    'bag' => '',
])
@if (isset($attributes['label']))
    <label for="{{ $inputId ?? $for }}" class="mb-1 block font-medium text-gray-700">
        {{ $attributes['label'] }}
        @if (isset($attributes['required'])) *@endif
    </label>
@endif
<input
    type="{{ $type }}"
    @if ($bag)
        {!! $attributes->merge(['class' =>"w-full form-control".($hasError($for,$bag) ? ' is-invalid' : '')]) !!}
    @else
        {!! $attributes->merge(['class' =>"w-full form-control".($hasError($for) ? ' is-invalid' : '')]) !!}
    @endif
    id="{{ $inputId ?? $for }}"
    name="{{ $for }}"
    placeholder="{{ $placeholder }} @if(isset($attributes['required']))*@endif"
    @if (collect($errors->keys())->first() == $for)
        autofocus
    @endif
    {{ $attributes }}
    value="{{ old($for,$value??'') }}"
/>
@if ($enableError)
    <x-website.ui.input-error-label for="{{ $for }}" bag="{{ $bag??null }}" />
@endif
