@props([
    'type' => 'blocks',
    'button_color' => 'btn-outline-color-4',
])
<div class="blocks-item container">
    <div class="w-full gap-10 lg:flex">
        <div class="w-full md:w-1/2 {{ $type }}-content">
            <x-website.page-blocks.content :block="$block" :buttonColor="$button_color" />
        </div>
        <div class="blocks-image w-full md:w-1/2">
            @if ($block->video)
                <x-media.video :video="$block->video" :classExtra="'mb-2'"></x-media.video>
            @else
                <x-website.page-blocks.image :block="$block" type="blocks" />
            @endif
        </div>
    </div>
</div>
