<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NewsVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[Test]
    public function index_returns_published_news(): void
    {
        $news = News::factory()->create(['is_active' => 1, 'published_at' => now()->subDay()]);

        $response = $this->getJson(route('developer.news.index'));

        $response->assertStatus(200);
        $this->assertSame([$news->id], $this->idsFrom($response->json('data')));
    }

    #[Test]
    public function index_returns_news_without_a_publication_date(): void
    {
        $news = News::factory()->create(['is_active' => 1, 'published_at' => null]);

        $response = $this->getJson(route('developer.news.index'));

        $response->assertStatus(200);
        $this->assertSame([$news->id], $this->idsFrom($response->json('data')));
    }

    #[Test]
    public function index_hides_unpublished_news(): void
    {
        News::factory()->create(['is_active' => 0, 'published_at' => now()->subDay()]);

        $response = $this->getJson(route('developer.news.index'));

        $response->assertStatus(200);
        $this->assertSame([], $this->idsFrom($response->json('data')));
    }

    #[Test]
    public function index_hides_news_dated_in_the_future(): void
    {
        News::factory()->create(['is_active' => 1, 'published_at' => now()->addWeek()]);

        $response = $this->getJson(route('developer.news.index'));

        $response->assertStatus(200);
        $this->assertSame([], $this->idsFrom($response->json('data')));
    }

    #[Test]
    public function index_hides_news_without_content_in_the_negotiated_locale(): void
    {
        $news = News::factory()->create(['is_active' => 1, 'published_at' => now()->subDay()]);
        $news->translations()->delete();

        $response = $this->getJson(route('developer.news.index'));

        $response->assertStatus(200);
        $this->assertSame([], $this->idsFrom($response->json('data')));
    }

    #[Test]
    public function show_returns_a_published_news(): void
    {
        $news = News::factory()->create(['is_active' => 1, 'published_at' => now()->subDay()]);

        $this->getJson(route('developer.news.show', $news->id))->assertStatus(200);
    }

    #[Test]
    public function show_returns_404_for_a_missing_id(): void
    {
        $this->getJson(route('developer.news.show', 99999))->assertStatus(404);
    }

    #[Test]
    public function show_returns_404_for_an_unpublished_news(): void
    {
        $news = News::factory()->create(['is_active' => 0, 'published_at' => now()->subDay()]);

        $this->getJson(route('developer.news.show', $news->id))->assertStatus(404);
    }

    #[Test]
    public function show_returns_404_for_a_news_dated_in_the_future(): void
    {
        $news = News::factory()->create(['is_active' => 1, 'published_at' => now()->addWeek()]);

        $this->getJson(route('developer.news.show', $news->id))->assertStatus(404);
    }

    #[Test]
    public function show_returns_404_when_content_is_missing_in_the_negotiated_locale(): void
    {
        $news = News::factory()->create(['is_active' => 1, 'published_at' => now()->subDay()]);
        $news->translations()->delete();

        $this->getJson(route('developer.news.show', $news->id))->assertStatus(404);
    }

    #[Test]
    public function index_and_show_hide_news_with_an_empty_title_in_the_negotiated_locale(): void
    {
        $news = News::factory()->create(['published_at' => today()]);
        $news->translations()->where('locale', app()->getLocale())->update(['title' => '']);

        $this->getJson(route('developer.news.index'))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(route('developer.news.show', $news->id))->assertNotFound();
    }

    /**
     * @param  array<int, array<string, mixed>>  $data
     * @return array<int, int>
     */
    private function idsFrom(array $data): array
    {
        return array_map(static fn (array $item): int => (int) $item['id'], $data);
    }
}
