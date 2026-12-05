@if ($video)
    <div class="">
        <iframe class="aspect-video w-full {{ $extra_class ?? '' }} " src="{{ $url }}" allowfullscreen></iframe>
    </div>
@endif
