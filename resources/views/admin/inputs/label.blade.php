@if (isset($properties['hint']) && $properties['hint'])
    <div class="flex justify-end pe-1">
        <base-pop-over tip-title="{{ $properties['hint'] }}">
            <i class="fa-solid fa-circle-info fa-xl cursor-help text-primary"></i>
        </base-pop-over>
    </div>
    @if (data_get($properties, 'help_id'))
        <span id="{{ $properties['help_id'] }}" class="sr-only">{{ $properties['hint'] }}</span>
    @endif
@endif
{{-- `for` only when the component rendered a control with the field id; the others are named by `aria-labelledby`. --}}
<label
    @if (data_get($properties, 'label_id')) id="{{ $properties['label_id'] }}" @endif
    @if (data_get($properties, 'label_for')) for="{{ $properties['field_id'] }}" @endif
    class="form-label sm:mb-0"
>
    {!! $properties['label'] !!}
    @if (isset($properties['required']) && $properties['required'])
        <mark aria-hidden="true">*</mark>
    @endif
    @if (isset($properties['extraMsg']) && $properties['extraMsg'])
        <br />
        <span class="text-[0.875em] extraMsg">({{ $properties['extraMsg'] }})</span>
    @endif
</label>
