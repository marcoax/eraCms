<aside class="news-latest">
    <p class="eyebrow mb-1 tracking-[.1em] text-ink-600 md:mb-2">{{ __('website.news.latest') }}</p>
    @foreach ($getLatestPost(6) as $latest_post)
        <a href="{{ $latest_post->getPermalink() }}" class="news-latest__item group">
            @if ($latest_post->hasImageMedia())
                <img
                    class="news-latest__image"
                    loading="lazy"
                    src="{{ era_image_url(optional($latest_post->imageMedia)->file_name,config('eraCms.image.small')) }}"
                    alt=""
                />
            @else
                <span class="news-latest__image dots" aria-hidden="true"></span>
            @endif
            <span class="flex flex-col gap-1.5">
                <span class="news-meta">{{ $latest_post->getFormattedDate() }}</span>
                <span class="text-[15px] leading-[1.3] font-semibold group-hover:text-accent">{{ $latest_post->title }}</span>
            </span>
        </a>
    @endforeach
    <a href="{{ $listUrl() }}" class="btn-pill btn-pill-outline mt-2 w-full md:mt-3">{{ trans('website.news.all_news') }}</a>
</aside>
