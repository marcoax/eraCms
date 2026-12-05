@props([
    'type' => 'blocks',
    'button_color' => 'btn-4-outline',
])
<div class="blocks-item container w-full">
    <div class="w-full gap-10 lg:flex">
        <div class="w-full justify-end lg:mb-0 lg:w-1/2">
            @if ($block->video)
                <x-media.video :video="$block->video" :classExtra="'mb-2'"></x-media.video>
            @else
                <x-website.page-blocks.image :block="$block" type="blocks" class="flex justify-end" />
            @endif
        </div>
        <div class="w-full lg:w-1/2 {{ $type }}-content">
            <x-website.page-blocks.content :block="$block" :buttonColor="$button_color" />
        </div>
    </div>
</div>
