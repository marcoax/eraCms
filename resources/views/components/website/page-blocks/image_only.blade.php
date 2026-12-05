@props([
    'type' => 'blocks',
    'button_color' => 'btn-outline-color-4',
])
<div class="blocks-item container">
    <div class="flex">
        <div class="blocks-image mb-2 w-full">
            @if ($block->video)
                <x-media.video :video="$block->video" :classExtra="'mb-2'"></x-media.video>
            @else
                <img
                    src="{{ era_image_url($block->image, config('eraCms.image.large'), $block->getMediaFolder()) }}"
                    class="img-fluid blocks-img w-100"
                    alt="{{ $block->title }}"
                />
            @endif
        </div>
    </div>
</div>
