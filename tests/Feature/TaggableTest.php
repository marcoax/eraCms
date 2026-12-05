<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TaggableTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_detaches_tags_when_tag_ids_are_null(): void
    {
        $news = News::factory()->hasAttached(Tag::factory())->create();

        $news->saveTags(null);

        $this->assertDatabaseCount('news_tag', 0);
    }
}
