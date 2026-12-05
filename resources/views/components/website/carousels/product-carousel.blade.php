<section {{ $attributes->merge(['class' => 'home-section']) }}>
    <div class="mx-auto flex w-full max-w-[1320px] flex-col gap-4 md:gap-8 md:px-6">
        <div class="flex items-end justify-between gap-4 px-4 md:px-0">
            <div class="flex flex-col gap-2">
                @if ($item->subtitle)
                    <p class="eyebrow hidden text-ink-600 md:block">{!! $item->subtitle !!}</p>
                @endif
                <h2 class="home-title-sans">{!! $item->title !!}</h2>
                @if ($item->description)
                    <div>{!! $item->description !!}</div>
                @endif
            </div>
            <x-website.ui.button
                :item="$item"
                :label="$item->btn_title ?: trans('website.see_all')"
                class="btn-see-all shrink-0"
            />
        </div>
        <div class="swiper product-carousel w-full px-4! md:px-0!">
            <div class="swiper-wrapper">
                @foreach ($carousel_items() as $index => $carousel_item)
                    <x-website.carousels.product-carousel-item :item="$carousel_item" />
                @endforeach
            </div>
            <div class="swiper-pagination product-carousel-swiper-pagination lg:hidden"></div>
        </div>
    </div>
</section>
@once
    @push('scripts')
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', () => {
                let productCarousel = new Swiper('.product-carousel', {
                    slidesPerView: 'auto',
                    spaceBetween: 12,
                    pagination: {
                        el: '.product-carousel-swiper-pagination',
                        clickable: true,
                    },
                    breakpoints: {
                        1024: {
                            slidesPerView: 4,
                            spaceBetween: 16,
                        },
                    },
                });
            });
        </script>
    @endpush
@endonce
