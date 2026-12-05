<div data-media-carousel {{ $attributes->merge(['class' => 'swiper '.$carousel_identifier]) }}>
    <div class="swiper-wrapper">
        @foreach ($gallery() as $media)
            <x-website.products.product-gallery-item
                :image="$media->file_name"
                :config="$config"
                class="swiper-slide-{{ $carousel_identifier }}"
            />
        @endforeach
    </div>
    <div class="swiper-button-prev {{ $carousel_identifier }}-button-prev"></div>
    <div class="swiper-button-next {{ $carousel_identifier }}-button-next"></div>
</div>
@once
    @push('scripts')
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('[data-media-carousel]').forEach((carousel) => {
                    new Swiper(carousel, {
                        loop: carousel.querySelectorAll('.swiper-slide').length > 1,
                        slidesPerView: 1,
                        spaceBetween: 10,
                        navigation: {
                            nextEl: carousel.querySelector('.swiper-button-next'),
                            prevEl: carousel.querySelector('.swiper-button-prev'),
                        },
                    });
                });
            });
        </script>
    @endpush
@endonce
