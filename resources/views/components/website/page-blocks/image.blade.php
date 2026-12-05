<div {{ $attributes->merge(['class' => 'blocks-image-container']) }}>
    <img
        src="{{ era_image_url($block->image, config('eraCms.image.medium'), $block->getMediaFolder()) }}"
        class="img-fluid blocks-img"
        alt="{{ $block->title }}"
    />
    <div class="blocks-image-overlay"></div>
</div>
