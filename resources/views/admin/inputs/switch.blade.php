{{-- A boolean field as a row with a switch: the hidden input posts 0 while the switch is off. --}}
<label class="switch-row">
    <span class="min-w-0">{!! $properties['label'] !!}</span>
    <input type="hidden" name="{{ $key }}" value="0" />
    <input type="checkbox" role="switch" name="{{ $key }}" value="1" class="form-switch" @checked($value == '1') />
</label>
