<section class="home-container flex flex-col gap-3 pb-8 md:gap-4 md:pb-14 pt-0">
    @if ($news->isEmpty())
        <p>{{ __('website.news.empty') }}</p>
        @if ($tag !== '')
            <a href="{{ $listUrl() }}" class="news-chip self-start">{{ __('website.news.all_news') }}</a>
        @endif
    @else
        @if ($featuredPost())
            <x-website.news.item :post="$featuredPost()" featured />
        @endif
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 md:gap-4 lg:grid-cols-3">
            @foreach ($gridPosts() as $post)
                <x-website.news.item :post="$post" />
            @endforeach
        </div>
    @endif
</section>
{{ $paginate() }}
