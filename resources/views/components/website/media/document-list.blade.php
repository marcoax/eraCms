@if ($hasGallery())
    <div {{ $attributes->merge(['class' => 'document-list']) }}>
        {!! $title ?? '' !!}
        <div class="flex flex-col">
            @foreach ($gallery() as $media)
                <x-website.media.document-list-item :item="$media" />
            @endforeach
        </div>
    </div>
@endif
