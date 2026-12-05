@props([
    'type' => 'blocks',
    'button_color' => 'btn-outline-color-4',
])
<div class="blocks-item bg-secondary container">
    <div class="flex flex-wrap">
        <div class="blocks-image mb-2 w-full">
            @if ($block->video)
                <x-media.video :video="$block->video" :classExtra="'mb-2'"></x-media.video>
            @elseif ($block->image)
                <img
                    src="{{ era_image_url($block->image, config('eraCms.image.large'), $block->getMediaFolder()) }}"
                    class="w-full"
                    alt="{{ $block->title }}"
                />
            @endif
        </div>
        <div class="w-full  {{ $type }}-content p-4">
            <x-website.page-blocks.content :block="$block" :buttonColor="$button_color" />
        </div>
    </div>
</div>
