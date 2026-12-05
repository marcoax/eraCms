<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Article;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ArticleVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[Test]
    public function index_returns_published_articles(): void
    {
        $article = Article::factory()->create(['is_active' => 1]);

        $response = $this->getJson(route('developer.articles.index'));

        $response->assertStatus(200);
        $this->assertSame([$article->id], $this->idsFrom($response->json('data')));
    }

    #[Test]
    public function index_hides_unpublished_articles(): void
    {
        Article::factory()->create(['is_active' => 0]);

        $response = $this->getJson(route('developer.articles.index'));

        $response->assertStatus(200);
        $this->assertSame([], $this->idsFrom($response->json('data')));
    }

    #[Test]
    public function show_returns_404_for_a_missing_id(): void
    {
        $this->getJson(route('developer.articles.show', 99999))->assertStatus(404);
    }

    #[Test]
    public function show_returns_404_for_an_unpublished_article(): void
    {
        $article = Article::factory()->create(['is_active' => 0]);

        $this->getJson(route('developer.articles.show', $article->id))->assertStatus(404);
    }

    /**
     * The endpoint must read the article table: a resource of the right `type`
     * carrying another model's row is still the wrong document.
     */
    #[Test]
    public function show_serves_the_requested_article_and_not_another_model(): void
    {
        Faq::factory()->create(['is_active' => 1, 'title' => 'A faq']);
        $article = Article::factory()->create(['is_active' => 1, 'title' => 'An article']);

        $response = $this->getJson(route('developer.articles.show', $article->id));

        $response->assertStatus(200);
        $response->assertJsonPath('data.type', 'articles');
        $response->assertJsonPath('data.id', (string) $article->id);
        $response->assertJsonPath('data.attributes.title', 'An article');
    }

    /**
     * A draft answering 404 on its own endpoint must not reappear inside
     * `included` when a published article links to it.
     */
    #[Test]
    public function include_hides_unpublished_children(): void
    {
        $parent = Article::factory()->create(['is_active' => 1]);
        $publishedChild = Article::factory()->create(['is_active' => 1, 'title' => 'Published child', 'parent_id' => $parent->id]);
        Article::factory()->create(['is_active' => 0, 'title' => 'Draft child', 'parent_id' => $parent->id]);

        $response = $this->getJson(route('developer.articles.show', $parent->id).'?include=children');

        $response->assertStatus(200);
        $this->assertSame(
            [(string) $publishedChild->id],
            array_column($response->json('data.relationships.children.data'), 'id'),
        );
        $this->assertSame(['Published child'], $this->includedTitlesFrom($response->json('included')));
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $included
     * @return array<int, string|null>
     */
    private function includedTitlesFrom(?array $included): array
    {
        return array_column(array_column($included ?? [], 'attributes'), 'title');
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
