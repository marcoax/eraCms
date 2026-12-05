<section class="home-section {{ $class }}">
    <div class="home-container grid gap-3 md:grid-cols-2 md:gap-4">
        <img
            src="{{ era_image_url($item->image, config('eraCms.image.large'), $item->getMediaFolder()) }}"
            alt="{{ $item->title }}"
            class="dots h-[260px] w-full rounded-card object-cover md:h-full md:min-h-[480px] md:rounded-card-lg lg:aspect-4/3 lg:h-auto lg:min-h-0"
        />
        <div class="flex flex-col gap-4 rounded-card bg-surface-inverse px-5 py-7 text-surface-inverse-foreground md:justify-between md:gap-8 md:rounded-card-lg md:p-14 lg:justify-start">
            @if ($item->subtitle)
                <p class="eyebrow text-ink-300">{{ $item->subtitle }}</p>
            @endif
            <div class="flex flex-col gap-4 md:gap-5">
                <h2 class="home-title-sans">{{ $item->title }}</h2>
                <div class="line-clamp-4 text-[15px] leading-relaxed text-ink-200 md:line-clamp-5 md:text-[17px]">{!! $item->description !!}</div>
            </div>
            <x-website.ui.button :item="$item" class="btn-pill btn-pill-light w-full md:w-auto md:self-start" />
        </div>
    </div>
</section>
