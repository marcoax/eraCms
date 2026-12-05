{{ $label ?? '' }}
<select
    name="{{ $name }}"
    id="{{ $name }}"
    {{ $attributes->merge(['class' => "suggest-remote". $class]) }}
    data-url="{{ route('admin.api.suggest') }}"
    data-section="{{ $section }}"
    data-field="{{ $name }}"
    data-placeholder="{{ trans('admin.label.'.$fieldConfig->get('label')) }}"
>
    @php($option = $selectedOption())
    @if ($option)
        <option value="{{ $option['id'] }}" selected>{{ $option['value'] }}</option>
    @endif
</select>
