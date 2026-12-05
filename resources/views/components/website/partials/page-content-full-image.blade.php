<section {{ $attributes->merge(['class' => 'page-section']) }}>
    <div class="home-container flex flex-col gap-8 md:gap-14">
        @if ($contentHasMedia())
            <div class="page-article__media page-article__media--wide">
                <x-website.partials.page-media-block :item="$article" />
            </div>
        @endif
        <article class="page-prose mx-auto w-full px-2 lg:px-0">
            <x-website.partials.page-body :description="$article->description" />
            <x-website.partials.page-doc :doc="$article" class="btn-pill btn-pill-outline mt-8 gap-2" />
            {{ $slot }}
        </article>
    </div>
</section>
