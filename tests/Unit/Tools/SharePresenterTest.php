<?php

namespace Tests\Unit\Tools;

use App\Models\Article;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SharePresenterTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function each_channel_shares_the_permalink_and_the_email_carries_the_plain_title(): void
    {
        $article = Article::factory()->create(['slug' => 'services', 'title' => 'Our<br>services & more']);
        $permalink = $article->getPermalink();

        $this->assertSame('https://www.linkedin.com/sharing/share-offsite/?url='.urlencode($permalink), $article->shareUrl('linkedin'));
        $this->assertSame('https://www.facebook.com/sharer.php?u='.urlencode($permalink), $article->shareUrl('facebook'));
        $this->assertSame('mailto:?subject=Our%20services%20%26%20more&body='.rawurlencode($permalink), $article->shareUrl('email'));
    }

    #[Test]
    public function copy_link_and_an_unknown_channel_have_no_url(): void
    {
        $article = Article::factory()->create(['slug' => 'services']);

        $this->assertNull($article->shareUrl('copy_link'));
        $this->assertNull($article->shareUrl('twitter'));
    }

    #[Test]
    public function a_news_item_shares_its_own_permalink(): void
    {
        Article::factory()->create(['slug' => 'news']);
        $news = News::factory()->create([
            app()->getLocale() => ['title' => 'Launch', 'slug' => 'launch', 'created_by' => 1, 'update_by' => 1],
        ]);

        $this->assertSame('https://www.facebook.com/sharer.php?u='.urlencode($news->getPermalink()), $news->shareUrl('facebook'));
    }
}
