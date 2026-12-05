<section
    class="page-hero"
    style="background-image: url('{{ era_image_url($getHeroMedia(), config('eraCms.image.large'), $article->getMediaFolder()) }}')"
>
    <div class="container-full h-100">
        <div class="row align-items-center position-relative justify-content-center h-100">
            <div class="page-hero-caption">
                <div>{{ $article->subtitle }}</div>
                <p class="h1">{{ $article->headingTitle() }}</p>
            </div>
        </div>
        <div class="scroll_down" data-target-end=".hero">Goto</div>
    </div>
</section>
