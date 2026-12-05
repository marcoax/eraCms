<?php

namespace Tests\Feature\Sluggable;

use App\eraCms\Sluggable\Slugger;
use App\Models\Article;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SluggerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_keeps_a_new_hand_written_slug_with_quotes_and_parentheses(): void
    {
        $slug = $this->slugFor(new Tag, "o'reilly-(x)");

        $this->assertSame("o'reilly-(x)", $slug);
    }

    #[Test]
    public function it_suffixes_a_taken_hand_written_slug_with_quotes_and_parentheses(): void
    {
        Tag::factory()->create(['slug' => "o'reilly-(x)"]);

        $this->assertSame("o'reilly-(x)-1", $this->slugFor(new Tag, "o'reilly-(x)"));
    }

    #[Test]
    public function it_counts_the_existing_numbered_copies_of_a_taken_slug(): void
    {
        Tag::factory()->create(['slug' => 'news']);
        Tag::factory()->create(['slug' => 'news-1']);
        Tag::factory()->create(['slug' => 'news-letter']);
        Tag::factory()->create(['slug' => 'newsx']);

        $this->assertSame('news-2', $this->slugFor(new Tag, 'news'));
    }

    #[Test]
    public function it_lowercases_a_hand_written_slug_before_deduplicating_it(): void
    {
        Tag::factory()->create(['slug' => 'news']);

        $this->assertSame('news-1', $this->slugFor(new Tag, 'News'));
    }

    #[Test]
    public function it_lowercases_a_hand_written_translated_slug(): void
    {
        $slug = (new Slugger)->setSlugAttributes(['field' => 'title'])
            ->sluggyTranslatable(new Article, 'Chi-Siamo', 'Ignored title', 'it');

        $this->assertSame('chi-siamo', $slug);
    }

    #[Test]
    public function it_does_not_count_the_record_being_updated(): void
    {
        $tag = Tag::factory()->create(['slug' => 'news']);
        Tag::factory()->create(['slug' => 'news-1']);

        $this->assertSame('news', $this->slugFor($tag, 'news'));
    }

    private function slugFor(Tag $tag, string $slug): string
    {
        return (new Slugger)->setSlugAttributes(['field' => 'title'])->sluggy($tag, $slug, 'Ignored title');
    }
}
