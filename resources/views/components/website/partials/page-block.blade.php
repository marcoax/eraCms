<section class="home-section {{ $class }}">
    <div class="home-container">
        <div class="flex flex-col gap-5 rounded-card bg-surface px-5 py-7 md:flex-row md:flex-wrap md:items-center md:justify-between md:gap-10 md:rounded-card-lg md:p-14">
            <div class="flex flex-col gap-2 md:flex-[1_1_380px] md:gap-3">
                @if ($item->subtitle)
                    <p class="eyebrow text-accent">{!! $item->subtitle !!}</p>
                @endif
                <h2 class="home-title-display-sm">{!! $item->title !!}</h2>
            </div>
            <div class="flex flex-col items-start gap-5 md:flex-[1_1_520px]">
                <div class="tags-content home-tags">{!! $item->description !!}</div>
                <x-website.ui.button :item="$item" class="btn-pill btn-pill-outline" />
            </div>
        </div>
    </div>
</section>
