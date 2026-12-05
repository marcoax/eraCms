<?php

namespace Tests\Feature\Website;

use App\Models\Article;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The news card and the news detail print the publication date in
 * `eraCms.website.option.date_format`.
 */
class NewsDateFormatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        Article::factory()->create(['slug' => 'news']);
    }

    #[Test]
    #[DataProvider('dateFormats')]
    public function the_news_card_and_detail_print_the_configured_date_format(?string $format, string $expectedDate): void
    {
        if ($format !== null) {
            config(['eraCms.website.option.date_format' => $format]);
        }

        $this->createPublishedNews('featured', '2026-03-10');
        $this->createPublishedNews('dated', '2026-03-04');

        $this->get('/news')
            ->assertOk()
            ->assertSee('<span class="news-meta">'.$expectedDate.'</span>', false);

        $this->get('/news/dated')
            ->assertOk()
            ->assertSee('md:text-[13px]">'.$expectedDate.'</p>', false);
    }

    /**
     * @return array<string, array{?string, string}>
     */
    public static function dateFormats(): array
    {
        return [
            'default d.m.Y' => [null, '04.03.2026'],
            'override' => ['Y/m/d', '2026/03/04'],
        ];
    }

    private function createPublishedNews(string $slug, string $publishedAt): News
    {
        return News::factory()->create([
            'published_at' => $publishedAt,
            app()->getLocale() => ['title' => ucfirst($slug), 'slug' => $slug, 'created_by' => 1, 'update_by' => 1],
            'it' => ['title' => ucfirst($slug), 'slug' => $slug, 'created_by' => 1, 'update_by' => 1],
        ]);
    }
}
