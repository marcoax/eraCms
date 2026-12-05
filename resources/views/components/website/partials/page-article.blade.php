<section {{ $attributes->merge(['class' => 'page-section']) }}>
    <div class="home-container page-article">
        <article class="page-article__body page-prose">
            <x-website.partials.page-body :description="$article->description" />
            {{ $slot }}
        </article>
        <aside class="page-article__aside">
            @if ($contentHasMedia())
                <div class="page-article__media">
                    <x-website.partials.page-media-block :item="$article" />
                </div>
            @endif
            <x-website.partials.page-doc :doc="$article" class="btn-pill btn-pill-outline gap-2" />
            {{ $aside ?? '' }}
        </aside>
    </div>
</section>
