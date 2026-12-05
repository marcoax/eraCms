{{-- The fields take two thirds on desktop; keep the same reading order on mobile. --}}
<div class="grid min-w-0 gap-6 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <div class="seo-fields flex min-w-0 flex-col gap-4">{!! $fields !!}</div>
    <div class="min-w-0">{!! $preview !!}</div>
</div>
