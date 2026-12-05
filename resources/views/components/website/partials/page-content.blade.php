<section {{ $attributes->merge(['class' => 'py-10']) }}>
    <div class="container">
        <div class="w-full gap-10 lg:flex">
            @if ($contentHasMedia())
                <div class="mb-4 w-full justify-end md:mb-12 lg:mb-0 lg:w-1/2">
                    <x-website.partials.page-media-block :item="$article" />
                </div>
            @endif
            <div class="{{ !$contentHasMedia()? "w-full":"w-full lg:w-1/2 " }}">
                <x-website.partials.page-title>
                    {{ $article->title }}
                    @if ($article->subtitle)
                        <x-slot name="subtitle">{{ $article->subtitle }}</x-slot>
                    @endif
                </x-website.partials.page-title>
                <x-website.partials.page-body :description="$article->description" />
                <x-website.partials.page-doc :doc="$article" />
            </div>
        </div>
    </div>
</section>
