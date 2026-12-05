<div {{ $attributes->merge(['class' => 'swiper-slide']) }}>
    <img src="{{ era_image_url($image, config($config), $attributes['folder']) }}" alt="" class="img-fluid w-100" />
</div>
