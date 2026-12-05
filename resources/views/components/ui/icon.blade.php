@switch($iconSet)
    @case('fontello')
        <i {{ $attributes->merge(['class' => 'icon-'.$names[0]]) }}></i>
        @break
    @case('mi')
        <i {{ $attributes->merge(['class' => 'material-icons']) }}>{{ $names[0] }}</i>
        @break
    @case('mdi')
        <i {{ $attributes->merge(['class' => 'mdi mdi-'.$names[0]]) }}></i>
        @break
    @default
        @if ($stacked)
            <span {{ $attributes->merge(['class' => 'fa-stack']) }}>
                <i class="fa-solid fa-{{ $names[0] }} fa-stack-2x"></i>
                <i class="{{ $variantClass }} fa-{{ $names[1] }} fa-stack-1x fa-inverse"></i>
            </span>
        @else
            <i {{ $attributes->merge(['class' => $variantClass.' fa-'.$names[0]]) }}></i>
        @endif
@endswitch
