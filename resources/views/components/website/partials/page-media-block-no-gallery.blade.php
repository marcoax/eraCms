@if ($item->video)
    <x-media.video :video="$item->video" />
@elseif ($item->image)
    <img
        src="{{ era_image_url($item->image, config('eraCms.image.medium')) }}"
        class="img-fluid blocks-img w-100"
        alt="{{ $item->title }}"
    />
@endif
