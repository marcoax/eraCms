<?php

namespace Tests\Feature\Component;

use App\Models\Article;
use App\Models\Domain;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaCarouselComponentTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_page_with_a_gallery_shows_every_gallery_image_in_a_carousel(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        $article = Article::factory()->create(['slug' => 'gallery-page', 'image' => '']);
        foreach (['first.jpg' => 1, 'second.jpg' => 2] as $fileName => $categoryId) {
            Media::factory()->create([
                'model_id' => $article->id,
                'model_type' => Article::class,
                'file_name' => $fileName,
                'media_category_id' => $categoryId,
            ]);
        }

        $html = $this->get('/gallery-page')->assertOk()->getContent();

        $this->assertStringContainsString('class="swiper page-carousel', $html);
        $this->assertSame(2, substr_count($html, 'swiper-slide-page-carousel'));
        $this->assertStringContainsString(era_image_url('first.jpg', config('eraCms.image.medium')), $html);
        $this->assertStringContainsString(era_image_url('second.jpg', config('eraCms.image.medium')), $html);
    }

    #[Test]
    public function a_gallery_of_only_unpublished_images_shows_the_cover_image_instead_of_an_empty_carousel(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        $article = Article::factory()->create(['slug' => 'gallery-page', 'image' => 'cover.jpg']);
        Media::factory()->create([
            'model_id' => $article->id,
            'model_type' => Article::class,
            'file_name' => 'hidden.jpg',
            'is_active' => 0,
        ]);

        $html = $this->get('/gallery-page')->assertOk()->getContent();

        $this->assertStringNotContainsString('class="swiper page-carousel', $html);
        $this->assertStringContainsString(era_image_url('cover.jpg', config('eraCms.image.medium')), $html);
    }

    #[Test]
    public function a_page_reads_its_gallery_with_one_query(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        $article = Article::factory()->create(['slug' => 'gallery-page', 'image' => '']);
        $this->attachGalleryImages($article, 2);

        $this->assertSame(
            2,
            $this->countGalleryQueries(fn () => $this->get('/gallery-page')->assertOk()),
            'one for the media block and its carousel, one for the thumbnail strip, which reads its own category',
        );
    }

    #[Test]
    public function a_subpage_reads_the_galleries_of_all_its_children_with_one_query(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        $template = Domain::factory()->create(['value' => 'template_subpage']);
        $parent = Article::factory()->create(['slug' => 'company', 'image' => 'cover.jpg', 'template_id' => $template->id]);
        foreach (range(1, 3) as $position) {
            $child = Article::factory()->create(['slug' => 'child-'.$position, 'image' => '', 'video' => '', 'parent_id' => $parent->id]);
            $this->attachGalleryImages($child, 2);
        }

        $html = '';
        $galleryQueries = $this->countGalleryQueries(function () use (&$html): void {
            $html = $this->get('/company')->assertOk()->getContent();
        });

        $this->assertSame(6, substr_count($html, 'swiper-slide-page-carousel'));
        $this->assertSame(2, $galleryQueries, 'one query for the parent, one for all its children');
    }

    #[Test]
    public function every_carousel_on_a_page_is_initialised(): void
    {
        $first = Article::factory()->create();
        $second = Article::factory()->create();
        $this->attachGalleryImages($first, 1);
        $this->attachGalleryImages($second, 1);

        $html = $this->blade(
            '<x-website.media.carousel :item="$first" carousel-identifier="first-carousel" />'
            .'<x-website.media.carousel :item="$second" carousel-identifier="second-carousel" />'
            .'@stack(\'scripts\')',
            ['first' => $first, 'second' => $second],
        );

        $this->assertSame(2, substr_count((string) $html, '<div data-media-carousel class="swiper '), 'each carousel carries the marker');
        $this->assertSame(1, substr_count((string) $html, "querySelectorAll('[data-media-carousel]')"), 'one script initialises every marked carousel');
        $this->assertStringNotContainsString("Swiper('.first-carousel'", (string) $html);
    }

    private function attachGalleryImages(Article $article, int $count): void
    {
        foreach (range(1, $count) as $position) {
            Media::factory()->create([
                'model_id' => $article->id,
                'model_type' => Article::class,
                'file_name' => "image-{$article->id}-{$position}.jpg",
            ]);
        }
    }

    private function countGalleryQueries(\Closure $render): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $render();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())
            ->filter(fn (array $query): bool => str_contains($query['query'], 'from "media"') && in_array('images', $query['bindings'], true))
            ->count();
    }
}
