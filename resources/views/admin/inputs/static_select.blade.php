<select name="{{ $key }}" class="form-select" {{ $control }}>
    @foreach ($options as $option_value => $label)
        <option value="{{ $option_value }}" @selected($option_value == $selected)>{{ $label }}</option>
    @endforeach
</select>
