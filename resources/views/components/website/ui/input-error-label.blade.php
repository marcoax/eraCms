@if ($bag)
    @error($for, $bag)
        <span {{ $attributes->merge(['class' => 'text-danger']) }}>{{ $message }}</span>
    @enderror
@else
    @error($for)
        <span {{ $attributes->merge(['class' => 'text-danger']) }}>{{ $message }}</span>
    @enderror
@endif
