@if ($featured)
    <a href="{{ $post->getPermalink() }}" aria-labelledby="news-title-{{ $post->getKey() }}" class="news-card news-card-featured group">
        @if ($imageUrl)
            <img class="news-card-featured__image" src="{{ $imageUrl }}" alt="" />
        @else
            <span class="news-card-featured__image dots" aria-hidden="true"></span>
        @endif
        <div class="flex flex-col gap-2.5 px-2 pb-2 md:gap-4 md:py-4 md:pr-6 md:pl-0">
            <span class="eyebrow tracking-[.1em] text-accent">{{ $meta }}</span>
            <h2 id="news-title-{{ $post->getKey() }}" class="news-card-featured__title">{{ $post->title }}</h2>
            <span class="news-card-featured__excerpt">{{ $post->getExcerpt(200, true) }}</span>
            <span class="mt-2 hidden self-start md:block">
                <span class="btn-pill btn-pill-outline">{{ trans('website.read_more') }}</span>
            </span>
        </div>
    </a>
@else
    <a href="{{ $post->getPermalink() }}" aria-labelledby="news-title-{{ $post->getKey() }}" class="news-card group">
        @if ($imageUrl)
            <img class="news-card__image" loading="lazy" src="{{ $imageUrl }}" alt="" />
        @else
            <span class="news-card__image dots" aria-hidden="true"></span>
        @endif
        <div class="flex min-w-0 flex-col gap-2 md:gap-2.5 md:px-2 md:pb-2">
            <span class="news-meta">{{ $meta }}</span>
            <h2 id="news-title-{{ $post->getKey() }}" class="news-card__title">{{ $post->title }}</h2>
            <span class="news-card__excerpt">{{ $post->getExcerpt(120, true) }}</span>
        </div>
    </a>
@endif
