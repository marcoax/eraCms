@props([
    'heading' => '',
])
@if ($slot != '')
    <div class="alert alert-info">
        @if ($heading)
            <h2 {{ $heading->attributes->class(['alert-heading text-[1.25rem]']) }}>{{ $heading }}</h2>
        @endif
        {{ $slot }}
    </div>
@endif
