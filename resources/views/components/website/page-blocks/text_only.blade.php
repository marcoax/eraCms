@props([
    'type' => 'blocks',
    'button_color' => 'btn-outline-color-4',
])
<div class="blocks-item container w-full">
    <div class="flex">
        <div class="w-full  {{ $type }}-content">
            <x-website.page-blocks.content :block="$block" :buttonColor="$button_color" />
        </div>
    </div>
</div>
