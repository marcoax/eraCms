@php
    $dateStart = data_get($model, 'date_start');
    $dateEnd = data_get($model, 'date_end');
@endphp
<div class="grid grid-cols-12 gap-x-6 cssRow">
    <div class="col-span-12 md:col-span-3 lg:col-span-5">
        <input
            name="date_start"
            type="text"
            value="{{ $dateStart?->format('d-m-Y') ?: $properties['default_value'] }}"
            class="form-control datetime-range"
            data-admin-date
            data-config='@json($properties['config'])'
            {{ $control }}
        />
    </div>
    <div class="col-span-12 md:col-span-3 lg:col-span-2 md:flex md:flex-col md:items-end md:justify-center md:text-right">
        <label for="{{ $properties['field_id'] }}-end" class="form-label md:mb-0">{{ trans('admin.label.date_end') }} <mark aria-hidden="true">*</mark></label>
    </div>
    <div class="col-span-12 md:col-span-3 lg:col-span-5">
        <input
            name="date_end"
            type="text"
            value="{{ $dateEnd?->format('d-m-Y') ?: $properties['default_value'] }}"
            class="form-control datetime-range"
            data-admin-date
            data-config='@json($properties['config'])'
            id="{{ $properties['field_id'] }}-end"
            aria-required="true"
        />
    </div>
</div>
