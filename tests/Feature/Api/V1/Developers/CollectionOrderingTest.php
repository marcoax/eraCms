<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Article;
use App\Models\Faq;
use App\Models\News;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * R39. Without an explicit ORDER BY, MySQL does not guarantee a stable order
 * between two queries, so a client paging through a collection can see the same
 * record twice or skip one.
 */
class CollectionOrderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    /**
     * @return array<int, int>
     */
    private function idsFrom(string $url): array
    {
        $response = $this->getJson($url);
        $response->assertStatus(200);

        return array_map('intval', array_column($response->json('data'), 'id'));
    }

    #[Test]
    public function content_collections_are_ordered_by_sort_then_id(): void
    {
        $third = Project::factory()->create(['is_active' => 1, 'sort' => 30]);
        $first = Project::factory()->create(['is_active' => 1, 'sort' => 10]);
        $second = Project::factory()->create(['is_active' => 1, 'sort' => 20]);

        $this->assertSame(
            [$first->id, $second->id, $third->id],
            $this->idsFrom('/api/v1/projects')
        );
    }

    #[Test]
    public function records_sharing_a_sort_value_fall_back_to_the_identifier(): void
    {
        $a = Faq::factory()->create(['is_active' => 1, 'sort' => 5]);
        $b = Faq::factory()->create(['is_active' => 1, 'sort' => 5]);

        $this->assertSame([$a->id, $b->id], $this->idsFrom('/api/v1/faqs'));
    }

    #[Test]
    public function articles_are_ordered_too(): void
    {
        $second = Article::factory()->create(['is_active' => 1, 'sort' => 20]);
        $first = Article::factory()->create(['is_active' => 1, 'sort' => 10]);

        $this->assertSame([$first->id, $second->id], $this->idsFrom('/api/v1/articles'));
    }

    #[Test]
    public function news_is_ordered_by_date_newest_first(): void
    {
        $older = News::factory()->create(['is_active' => 1, 'published_at' => now()->subDays(5)]);
        $newer = News::factory()->create(['is_active' => 1, 'published_at' => now()->subDay()]);

        $this->assertSame([$newer->id, $older->id], $this->idsFrom('/api/v1/news'));
    }
}
