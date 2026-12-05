@if ($tags->isNotEmpty())
    <nav aria-label="Tags" class="news-tag-filter">
        <a href="{{ $listUrl() }}"@if ($active === '') aria-current="page"@endif class="news-chip">
            {{ trans('website.news.all') }}
        </a>
        @foreach ($tags as $tag)
            <a href="{{ $listUrl($tag->slug) }}"@if ($active === $tag->slug) aria-current="page"@endif class="news-chip">
                {{ $tag->title }}
            </a>
        @endforeach
    </nav>
@endif
