@props([
    'caption',
    'title',
])
<section {{ $attributes->merge(['class' => 'flex w-full items-center justify-center']) }}>
    <div class="w-full text-center lg:w-2/4">
        @if (isset($caption))
            <h5 {{ $caption->attributes->merge(['class'=>'']) }}>{{ $caption }}</h5>
        @endif
        @if (isset($title))
            <h1 {{ $title->attributes->class([]) }}>{{ $title }}</h1>
        @endif
        {{ $slot }}
    </div>
</section>
