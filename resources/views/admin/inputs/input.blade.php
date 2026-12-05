<input
    type="{{ data_get($properties,'type','text') }}"
    class="{{ data_get($properties,'class') }}"
    name="{{ $key }}"
    autocomplete="off"
    @foreach ($properties as $key => $property)
        {{ $key }}="{{ $property }}"
    @endforeach
    @required(data_get($properties, 'required'))
    @readonly(data_get($properties, 'readonly'))
    value="{{ $value }}"
/>
