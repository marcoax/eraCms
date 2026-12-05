@props(['id'])
<div @if ($id != '') id="{{ $id }}" @endif {{ $attributes->merge(['class' =>'card']) }}>
    <div class="side-bar-card-title flex items-center justify-between gap-2">
        <h2 class="m-0 text-[15px] font-semibold text-foreground">{!! $title !!}</h2>
        {!! $action??null !!}
    </div>
    <hr />
    {{ $slot }}
</div>
