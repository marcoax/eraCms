<?php

namespace Tests\Feature\Api\User\V1;

use App\Models\News;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestWith(['/api/v1/tags'])]
    #[TestWith(['/api/v1/tags/news'])]
    public function without_a_token_the_tags_are_not_listed(string $uri): void
    {
        Tag::factory()->create();

        $this->getJson($uri)
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertExactJson([
                'errors' => [
                    ['status' => '401', 'title' => 'Unauthorized', 'detail' => 'Authentication required.'],
                ],
            ]);
    }

    #[Test]
    public function without_a_relation_every_tag_is_listed_by_title(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $bravo = Tag::factory()->create(['title' => 'Bravo']);
        $charlie = Tag::factory()->create(['title' => 'Charlie']);
        $alpha = Tag::factory()->create(['title' => 'Alpha']);

        $this->getJson('/api/v1/tags')
            ->assertOk()
            ->assertJsonPath('data.*.id', [
                (string) $alpha->id,
                (string) $bravo->id,
                (string) $charlie->id,
            ]);
    }

    #[Test]
    public function the_news_relation_lists_only_tags_used_by_news(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ['news' => $newsTag] = $this->createTagsUsedByNewsAndProjects();

        $this->getJson('/api/v1/tags/news')
            ->assertOk()
            ->assertJsonPath('data.*.id', [(string) $newsTag->id]);
    }

    #[Test]
    public function the_projects_relation_lists_only_tags_used_by_projects(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ['projects' => $projectTag] = $this->createTagsUsedByNewsAndProjects();

        $this->getJson('/api/v1/tags/projects')
            ->assertOk()
            ->assertJsonPath('data.*.id', [(string) $projectTag->id]);
    }

    #[Test]
    #[DataProvider('undeclaredRelations')]
    public function an_undeclared_relation_is_not_found_and_leaves_tags_intact(string $relation): void
    {
        Sanctum::actingAs(User::factory()->create());
        Tag::factory()->count(3)->create();

        $this->getJson('/api/v1/tags/'.$relation)
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertExactJson([
                'errors' => [
                    ['status' => '404', 'title' => 'Not Found', 'detail' => 'The requested resource does not exist.'],
                ],
            ]);

        $this->assertDatabaseCount('tags', 3);
        $this->assertDatabaseCount('tag_translations', 3);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function undeclaredRelations(): array
    {
        return [
            'truncate' => ['truncate'],
            'deleteTranslations' => ['deleteTranslations'],
        ];
    }

    /**
     * One tag attached to a news item, one to a project and one unused.
     *
     * @return array{news: Tag, projects: Tag}
     */
    private function createTagsUsedByNewsAndProjects(): array
    {
        $newsTag = Tag::factory()->create();
        $projectTag = Tag::factory()->create();
        Tag::factory()->create();
        News::factory()->hasAttached($newsTag)->create();
        Project::factory()->hasAttached($projectTag)->create();

        return ['news' => $newsTag, 'projects' => $projectTag];
    }
}
