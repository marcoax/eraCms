@if (data_get($properties, 'row-item', 'start') == 'start')
    <div class="grid grid-cols-12 gap-x-6 cssRow mb-3 {{ (isset($properties['cssRow']))? $properties['cssRow']: '' }}">
@endif
@if (isset($properties['headerLabel']))
    <div class="col-span-12">
        <h2 class="text-[1.25rem]">{{ $properties['headerLabel'] }}</h2>
    </div>
@endif
@if (data_get($properties, 'is_full_component'))
    {!! $form_element !!}
@else
    <div class="{{ data_get($properties,'label_css','col-span-12 sm:col-span-3 lg:col-span-2 sm:flex sm:flex-col sm:items-end sm:justify-center sm:text-right') }}">
        @include('admin.inputs.label')
    </div>

    <div class="{{ $css_class ?: 'col-span-12 sm:col-span-9 lg:col-span-10' }}">{!! $form_element !!}</div>
@endif

@if (data_get($properties, 'row-item', 'stop') == 'stop')
    </div>
@endif
