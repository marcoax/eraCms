@props([
    'article' => null,
    'title' => null,
    'current' => null,
    'crumbs' => [],
])
<section class="page-heading-section">
    <div class="home-container">
        <div class="page-heading dotsd">
            <nav aria-label="Breadcrumb" class="page-heading__breadcrumb">
                <a href="{{ url_locale('/') }}">{{ trans('website.home') }}</a>
                @foreach ($crumbs as $crumb)
                    <span aria-hidden="true">/</span>
                    <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                @endforeach
                @if (! $crumbs && $article?->parent)
                    <span aria-hidden="true">/</span>
                    <a href="{{ $article->parent->getPermalink() }}">{{ $article->parent->plainTitle() }}</a>
                @endif
                <span aria-hidden="true">/</span>
                <span aria-current="page" class="text-surface-inverse-foreground">{{ $current ?? ($article?->menu_title ?: $article?->plainTitle()) ?? $title }}</span>
            </nav>
            <div class="page-heading__main">
                <div class="flex flex-col gap-3">
                    @if ($article?->subtitle)
                        <p class="eyebrow flex items-center gap-2.5 md:text-[13px]">
                            <span class="dot-bullet" aria-hidden="true"></span>
                            {{ $article->subtitle }}
                        </p>
                    @endif
                    <h1 class="page-title">{{ $title ?? $article->headingTitle() }}</h1>
                </div>
                @if ($slot->isNotEmpty())
                    <div class="page-heading__lead">{{ $slot }}</div>
                @endif
            </div>
        </div>
    </div>
</section>
