<header class="mx-auto max-w-[1320px] px-5 pt-6 pb-6 md:px-6 md:pt-14 md:pb-10">
    <nav aria-label="Breadcrumb" class="news-breadcrumb mb-5 md:mb-7">
        <a href="{{ $listUrl() }}" class="py-1 md:hidden">← {{ $listTitle }}</a>
        <a href="{{ url_locale('/') }}" class="hidden md:inline">{{ trans('website.home') }}</a>
        <span aria-hidden="true" class="hidden md:inline">/</span>
        <a href="{{ $listUrl() }}" class="hidden md:inline">{{ $listTitle }}</a>
        <span aria-hidden="true" class="hidden md:inline">/</span>
        <span class="hidden truncate text-primary md:inline">{{ $news->title }}</span>
    </nav>
    @if ($meta)
        <p class="eyebrow mb-3 tracking-[.1em] text-accent md:mb-4 md:text-[13px]">{{ $meta }}</p>
    @endif
    <h1 class="news-title">{{ $news->title }}</h1>
    @if ($news->subtitle)
        <p class="mt-4 mb-0 text-[17px] leading-[1.55] text-ink-750 md:mt-6 md:text-[21px]">{{ $news->subtitle }}</p>
    @endif
</header>
<div class="home-container pb-6 md:pb-10">
    @if ($news->video)
        {{-- An embedded video cannot be cropped to the 21:9 hero: it keeps 16:9 within the header's column. --}}
        <div class="mx-auto max-w-[1320px]">
            <x-media.video :video="$news->video" classExtra="rounded-[20px] md:rounded-card-lg" />
        </div>
    @elseif ($news->hasImageMedia())
        <img src="{{ $heroImageUrl }}" alt="{{ $news->title }}" class="news-hero" />
    @else
        <div class="news-hero dots"></div>
    @endif
</div>
<section class="home-container flex flex-col gap-8 pt-0 pb-8 md:pb-14 lg:flex-row lg:items-start lg:gap-14">
    <article class="news-single min-w-0 flex-1 px-2 lg:ml-auto md:px-0">
        <div class="news-body">
            {!! $news->description !!}
        </div>
        @if ($news->hasBlocks())
            <div class="page-blocks flex flex-col gap-3 md:gap-4">
                @foreach ($news->blocks()->sorted()->get() as $block)
                    <x-website.page-blocks.item :block="$block" type="blocks" />
                @endforeach
            </div>
        @endif
        <x-website.partials.page-doc :doc="$news" class="news-chip mt-4 gap-2" />
        <div class="mt-6 flex flex-col gap-4 border-t border-ink-150 p-2 md:mt-8 md:flex-row md:flex-wrap md:items-center md:justify-between">
            @if ($news->tags->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    @foreach ($news->tags as $tag)
                        <a href="{{ $listUrl($tag->slug) }}" class="news-chip text-xs">#{{ $tag->title }}</a>
                    @endforeach
                </div>
            @endif
            <x-website.widgets.sharer :item="$news" />
        </div>
    </article>
    {{ $slot }}
</section>
