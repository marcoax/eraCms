<div class="color-picker input-group">
    <input
        name="{{ $key }}"
        {{ $control }}
        type="text"
        data-clearable="{{ data_get($properties, 'clearable', true) ? 'true' : 'false' }}"
        value="{{ $value }}"
        class="form-control  {{ data_get($properties,'cssClass') }}"
    />
</div>
