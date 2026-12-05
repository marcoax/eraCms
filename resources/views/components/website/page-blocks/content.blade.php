@if ($block->subtitle)
    <h5 class="blocks-subtitle text-accent">{!! $block->subtitle !!}</h5>
@endif
<h2 class="blocks-title">{{ $block->title }}</h2>
{!! $block->description !!}
<div class="gap mt-6 flex gap-4">
    <x-website.ui.button :item="$block" class="btn btn-lg {{ $buttonColor ?? 'btn-4-outline' }}" />
    <x-website.ui.button label="my label" :item="$block" class="btn btn-lg {{ $buttonColor ?? 'btn-5-outline' }}" />
</div>
<x-website.partials.page-doc :doc="$block" class="mt-2" />
