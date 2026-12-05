@props(['icon' => null])
<a {{ $attributes->merge(['class' => 'flex min-h-[44px] items-center gap-2.5 rounded-md px-2.5 text-foreground hover:bg-muted lg:min-h-[38px]']) }}>@if ($icon)<x-ui.icon :name="$icon" class="w-4 shrink-0 text-center text-muted-foreground" />@endif{{ $slot }}</a>
