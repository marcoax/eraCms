<section {{ $attributes->merge(['class' => '']) }}>
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h1 class="text-primary mb-0">{{ $article->headingTitle() }}</h1>
                <h2 class="subtitle text-accent mb-3">{{ $article->subtitle }}</h2>
                <x-website.partials.page-body :description="$article->description" />
                {{ $slot }}
                <section class="border-bottom border-color-2 p-0 pt-2"></section>
            </div>
        </div>
    </div>
</section>
