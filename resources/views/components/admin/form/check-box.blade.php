<div class="btn-group" {{ $group }}>
    <input
        onclick="document.getElementById('{{ data_get($properties, 'booleanInputId') }}').value = 1"
        type="radio"
        class="btn-check"
        name="{!! $key !!}"
        id="{{ data_get($properties, 'booleanInputId') }}_1"
        autocomplete="off"
        {{ $properties['checkedYes'] }}
    />
    <label class="btn btn-outline-toggle" for="{{ data_get($properties, 'booleanInputId') }}_1"
        >{{ trans('admin.label.btn_yes') }}
    </label>
    <input
        onclick="document.getElementById('{{ data_get($properties, 'booleanInputId') }}').value = 0"
        type="radio"
        class="btn-check"
        name="{!! $key !!}"
        id="{{ data_get($properties, 'booleanInputId') }}_2"
        autocomplete="off"
        {{ $properties['checkedNo'] }}
    />
    <label class="btn btn-outline-toggle" for="{{ data_get($properties, 'booleanInputId') }}_2"
        >{{ trans('admin.label.btn_no') }}
    </label>
    <input
        id="{{ data_get($properties, 'booleanInputId') }}"
        name="{!! $key !!}"
        type="hidden"
        class="form-control"
        value="{{ $value }}"
    />
</div>
