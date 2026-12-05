@props([
    'bag' => '',
])
@if (isset($attributes['label']))
    <label for="{{ $inputId ?? $for }}" class="mb-1 font-medium text-gray-700">
        {{ $attributes['label'] }}
        @if (isset($attributes['required'])) *@endif
    </label>
@endif
<base-password
    id="{{ $inputId ?? $for }}"
    name="{{ $for }}"
    :clearable="false"
    :required='@json($attributes->has("required"))'
    :error='@json($enableError ? $errors->getBag($bag ?: "default")->first($for) : "")'
    placeholder="{{ $placeholder }} @if(isset($attributes['required']))*@endif"
    @if (collect($errors->getBag($bag ?: 'default')->keys())->first() == $for)
        autofocus
    @endif
    {{ $attributes->except(['label', 'required', 'value'])->merge(['class' => 'w-full form-control']) }}
></base-password>
