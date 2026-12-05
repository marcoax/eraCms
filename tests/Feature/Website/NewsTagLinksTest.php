<?php

namespace Tests\Feature\Website;

use App\Models\Article;
use App\Models\News;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NewsTagLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        Article::factory()->create(['slug' => 'news']);
    }

    #[Test]
    public function the_news_list_filters_by_tag_through_links_to_the_tag_route(): void
    {
        $events = Tag::factory()->create(['title' => 'Events', 'slug' => 'events']);
        Tag::factory()->create(['title' => 'Unused', 'slug' => 'unused']);
        $this->createPublishedNews('launch', 'Launch party')->tags()->attach($events);

        $this->get('/news')->assertOk()
            ->assertSee('href="'.url_locale('news/tags/events').'"', false)
            ->assertDontSee('Unused');

        $this->get('/news/tags/events')->assertOk()
            ->assertSee('href="'.url_locale('news/tags/events').'" aria-current="page"', false);
    }

    #[Test]
    public function an_out_of_range_page_returns_to_the_first_page_of_the_same_archive(): void
    {
        config(['eraCms.website.option.pagination.news_index' => 1]);
        $this->createPublishedNews('first', 'First story');
        $this->createPublishedNews('second', 'Second story');

        $this->get('/news?page=2')->assertOk()->assertSee('class="news-card group"', false);
        $this->get('/news?page=999')->assertRedirect(News::listUrl());
        $this->get('/news/tags/events?page=999')->assertRedirect(News::listUrl('events'));
    }

    #[Test]
    public function an_empty_tag_offers_a_way_back_to_the_populated_archive(): void
    {
        $this->createPublishedNews('launch', 'Launch party');

        $this->get('/news/tags/unused')->assertOk()
            ->assertSee(__('website.news.empty'))
            ->assertSee(__('website.news.all_news'));

        $this->get('/news')->assertOk()->assertSee('Launch party')->assertDontSee(__('website.news.empty'));
    }

    #[Test]
    public function a_news_links_its_own_tags_to_the_filtered_list(): void
    {
        $events = Tag::factory()->create(['title' => 'Events', 'slug' => 'events']);
        $this->createPublishedNews('launch', 'Launch party')->tags()->attach($events);

        $this->get('/news/launch')->assertOk()
            ->assertSee('href="'.url_locale('news/tags/events').'"', false);
    }

    private function createPublishedNews(string $slug, string $title): News
    {
        return News::factory()->create([
            'published_at' => today(),
            app()->getLocale() => ['title' => $title, 'slug' => $slug, 'created_by' => 1, 'update_by' => 1],
        ]);
    }
}
