<input
    type="{{ data_get($properties,'type','email') }}"
    class="{{ data_get($properties,'class','form-control') }}"
    name="{{ $key }}"
    {{ $control }}
    autocomplete="off"
    @readonly(data_get($properties, 'readonly'))
    @required(data_get($properties, 'required'))
    value="{{ $value }}"
/>
