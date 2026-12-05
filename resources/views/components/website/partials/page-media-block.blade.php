@if ($item->video)
    <x-media.video :video="$item->video" />
@elseif ($item->hasGallery())
    <x-website.media.carousel :item="$item" class="border-light bg-light border pb-3"> </x-website.media.carousel>
@else
    <img
        src="{!! era_image_url($item->image, config('eraCms.image.medium')) !!}"
        alt="{{ $item->title }}"
        border="0"
        class="mb-5 w-full md:mb-0"
    />
@endif
