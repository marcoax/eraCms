@if ($shouldShowThumbnailGallery())
    <section {{ $attributes->merge(['class' => '']) }}>
        <div class="home-container">
            <div class="w-full">
                {!! $title ?? '' !!} <!-- Gallery -->
                @php $config = $getThumbnailConfig() @endphp
                <div class="grid grid-cols-{{ $config['grid_cols_mobile'] }} sm:grid-cols-{{ $config['grid_cols_tablet'] }} lg:grid-cols-{{ $config['grid_cols_desktop'] }} gap-4">
                    @foreach ($getThumbnailGallery() as $index => $item)
                        <div class="thumbnail-item relative overflow-hidden rounded-2xl">
                            <a href="{{ ma_get_image_from_repository($item->file_name) }}" class="lightbox">
                                <img
                                    src="{{ $getOptimizedImageUrl($item->file_name) }}"
                                    alt="{{ $item->alt }}"
                                    class="thumbnail-image aspect-square w-full rounded-2xl object-cover"
                                />
                                <div class="thumbnail-caption absolute right-0 bottom-0 left-0 bg-surface-inverse/60 px-3 py-2">
                                    <h6 class="thumbnail-caption-title m-0 font-mono text-xs text-surface-inverse-foreground uppercase">{{ $item->title }}</h6>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endif
