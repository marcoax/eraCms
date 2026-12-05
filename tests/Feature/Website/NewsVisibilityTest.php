<?php

namespace Tests\Feature\Website;

use App\Models\Article;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NewsVisibilityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_news_list_and_localized_detail_share_publication_requirements(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        Article::factory()->create(['slug' => 'news']);

        $this->createNewsWithSlug('eligible', 'Eligible news');
        $this->createNewsWithSlug('undated', 'Undated news', ['published_at' => null]);
        $future = $this->createNewsWithSlug('future', 'Future news', ['published_at' => now()->addWeek()]);
        $this->createNewsWithSlug('draft', 'Draft news', ['is_active' => 0]);
        $this->createNewsWithSlug('empty-title', '');
        $missing = $this->createNewsWithSlug('missing-locale', 'Not the current language');
        $missing->translations()->where('locale', app()->getLocale())->delete();

        $this->assertTrue(News::active()->whereKey($future->id)->exists());
        $this->get('/news')->assertOk()->assertSee('Eligible news')->assertSee('Undated news')
            ->assertDontSee('Future news')->assertDontSee('Draft news')
            ->assertDontSee('empty-title')->assertDontSee('missing-locale');
        $this->get('/news/eligible')->assertOk()->assertViewIs('website.news.single');
        $this->get('/news/undated')->assertOk()->assertViewIs('website.news.single');

        foreach (['future', 'draft', 'empty-title', 'missing-locale'] as $slug) {
            $this->get('/news/'.$slug)->assertRedirect(url_locale('/'));
        }
    }

    #[Test]
    public function an_undated_news_sorts_by_its_creation_date_in_the_latest_news(): void
    {
        $older = $this->createNewsWithSlug('older', 'Older news', ['published_at' => now()->subDays(5)]);
        $recent = $this->createNewsWithSlug('recent', 'Recent news', ['published_at' => now()->subDays(3)]);
        $undated = $this->createNewsWithSlug('undated', 'Undated news', ['published_at' => null]);

        $this->assertSame([$undated->id, $recent->id], News::latestPublished(2)->pluck('id')->all());
        $this->assertSame([$undated->id, $recent->id, $older->id], News::findPublished()->pluck('id')->all());
    }

    private function createNewsWithSlug(string $slug, string $title, array $attributes = []): News
    {
        return News::factory()->create($attributes + [
            'published_at' => today(),
            app()->getLocale() => ['title' => $title, 'slug' => $slug, 'created_by' => 1, 'update_by' => 1],
            'it' => ['title' => 'Notizia', 'slug' => $slug, 'created_by' => 1, 'update_by' => 1],
        ]);
    }
}
