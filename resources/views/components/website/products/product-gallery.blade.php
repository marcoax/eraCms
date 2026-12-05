<div {{ $attributes->merge(['class' => 'swiper '.$carousel_identifier]) }}>
    <div class="swiper-wrapper">
        <x-website.products.product-gallery-item
            :image="$item->image"
            folder="products"
            :config="$config"
            class="swiper-slide-{{ $carousel_identifier }}"
        />
        @foreach ($gallery() as $index => $item)
            <x-website.products.product-gallery-item
                :image="$item->file_name"
                :config="$config"
                class="swiper-slide-{{ $carousel_identifier }}"
            />
        @endforeach
    </div>
    <!-- If we need navigation buttons -->
    <div class="swiper-button-prev {{ $carousel_identifier }}-button-prev"></div>
    <div class="swiper-button-next {{ $carousel_identifier }}-button-next"></div>
</div>
<!--Grid column-->
@once
    @push('scripts')
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', () => {
                let {{Str::camel($carousel_identifier)}} = new Swiper('.{{$carousel_identifier}}', {
                    // Optional parameters
                    loop: true,
                    slidesPerView: 1,
                    spaceBetween: 10,
                    slidesPerGroup: 1,
                    // If we need pagination
                    pagination: {
                        el: '.{{$carousel_identifier}}-swiper-pagination',
                        clickable: true,
                    }, // Navigation arrows
                    navigation: {
                        nextEl: '.{{$carousel_identifier}}-button-next',
                        prevEl: '.{{$carousel_identifier}}-button-prev',
                    },
                });
            });
        </script>
    @endpush
@endonce
