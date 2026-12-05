<header id="carousel" class="home-container pt-1 md:pt-2">
    <div class="dotsd relative h-[560px] overflow-hidden rounded-card text-white md:h-[620px] md:rounded-card-lg">
        <div class="swiper header-carousel absolute! inset-0">
            <div class="swiper-wrapper">
                @foreach ($slides() as $index => $slide)
                    <div class="swiper-slide flex! flex-col justify-end p-6 md:p-12">
                        <img
                            src="{{ era_image_url($slide->image, ['w' => 1920, 'h' => 1000, 'c' => 'cover', 'q' => 70]) }}"
                            alt=""
                            class="absolute inset-0 size-full object-cover"
                        />
                        <div class="absolute inset-0 bg-linear-to-t from-black/70 via-black/20 to-transparent"></div>
                        <div class="absolute inset-x-0 top-0 h-[140px] bg-linear-to-b from-black/40 to-transparent"></div>
                        <div class="relative flex max-w-[900px] flex-col gap-2.5 md:gap-3">
                            <p class="m-0 flex items-center gap-2.5 font-mono text-xs tracking-[.08em] uppercase md:text-sm">
                                <span class="dot-bullet"></span>{{ $slide->description }}
                            </p>
                            <h1 class="home-title-hero">{{ $slide->title }}</h1>
                            <div class="mt-3.5 flex flex-col gap-3 md:mt-5 md:flex-row md:self-start">
                                <x-website.ui.button :item="$slide" class="btn-pill btn-pill-light w-full md:w-auto" />
                                @if ($videoUrl)
                                    <a href="{{ $videoUrl }}" target="_blank" rel="noopener" class="btn-pill btn-pill-outline-light w-full md:w-auto">
                                        {{ trans('website.watch_video') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="swiper-button-prev header-carousel-button-prev"></div>
            <div class="swiper-button-next header-carousel-button-next"></div>
        </div>
        <div class="pointer-events-none absolute inset-x-6 top-20 z-10 flex justify-end font-mono text-[11px] tracking-[.1em] text-ink-200 uppercase md:inset-x-12 md:top-24 md:text-xs">
            <span class="header-carousel-pagination"></span>
        </div>
    </div>
</header>

@push('scripts')
    <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', () => {
            const headerCarousel = new Swiper('.header-carousel', {
                // Optional parameters
                loop: true,
                // If we need pagination
                pagination: {
                    el: '.header-carousel-pagination',
                    type: 'custom',
                    renderCustom: (swiper, current, total) =>
                        `${String(current).padStart(2, '0')} — ${String(total).padStart(2, '0')}`,
                },
                // Navigation arrows
                navigation: {
                    nextEl: '.header-carousel-button-next',
                    prevEl: '.header-carousel-button-prev',
                },
            });
        });
    </script>
@endpush
