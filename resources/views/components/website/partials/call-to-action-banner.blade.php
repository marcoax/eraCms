<section {{ $attributes->merge(['class' => 'home-section']) }}>
    <div class="home-container">
        <div
            class="page-banner-info dotsd relative overflow-hidden rounded-card px-6 py-14 text-center text-white md:rounded-card-lg md:px-12 md:py-24"
            style="background-image: url('{{ era_image_url($item->image, config('eraCms.image.large'), $item->getMediaFolder()) }}')"
        >
            <div class="background-overlay-black dotsd"></div>
            <div class="relative flex flex-col items-center gap-4 md:gap-5">
                <div class="flex items-center gap-2.5">
                    <span class="dot-bullet size-2.5 md:size-3"></span>
                    @if (isset($item?->subtitle))
                        <span class="eyebrow text-ink-200">{{ $item?->subtitle }}</span>
                    @endif
                </div>
                @if (isset($item?->title))
                    <h2 class="home-title-display-lg max-w-[820px]">{{ $item?->title }}</h2>
                @endif
                <div class="max-w-[560px] text-[15px] text-ink-200 md:text-lg">{!! $item?->description !!}</div>
                <x-website.ui.button :item="$item" class="btn-pill btn-pill-accent mt-3 w-full md:mt-4 md:w-auto" />
                {{ $slot }}
            </div>
        </div>
    </div>
</section>
