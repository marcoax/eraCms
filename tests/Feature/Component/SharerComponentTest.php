<?php

namespace Tests\Feature\Component;

use App\Models\Article;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SharerComponentTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_offers_the_configured_channels_in_their_order(): void
    {
        config(['eraCms.website.option.share' => ['linkedin', 'facebook', 'email', 'copy_link']]);
        $article = Article::factory()->create(['slug' => 'services', 'title' => 'Our<br>services']);
        $permalink = $article->getPermalink();

        $this->blade('<x-website.widgets.sharer :item="$item" />', ['item' => $article])
            ->assertSeeInOrder([
                'https://www.linkedin.com/sharing/share-offsite/?url='.urlencode($permalink),
                'https://www.facebook.com/sharer.php?u='.urlencode($permalink),
                'mailto:?subject=Our%20services&amp;body='.rawurlencode($permalink),
                'data-copy-link="'.$permalink.'"',
            ], false)
            ->assertSee('data-copy-unavailable-label="'.trans('website.share.link_copy_unavailable').'"', false);
    }

    #[Test]
    public function a_channel_left_out_of_the_config_is_not_offered(): void
    {
        config(['eraCms.website.option.share' => ['email']]);
        $article = Article::factory()->create(['slug' => 'services']);

        $this->blade('<x-website.widgets.sharer :item="$item" />', ['item' => $article])
            ->assertSee('mailto:', false)
            ->assertDontSee('linkedin.com', false)
            ->assertDontSee('facebook.com', false)
            ->assertDontSee('data-copy-link', false);
    }

    #[Test]
    public function the_news_detail_shares_through_the_same_widget(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        config(['eraCms.website.option.share' => ['linkedin', 'copy_link']]);
        Article::factory()->create(['slug' => 'news']);
        $news = News::factory()->create([
            'published_at' => today(),
            app()->getLocale() => ['title' => 'Launch', 'slug' => 'launch', 'created_by' => 1, 'update_by' => 1],
        ]);

        $this->get('/news/launch')
            ->assertOk()
            ->assertSee('linkedin.com', false)
            ->assertSee('data-copy-link="'.$news->getPermalink().'"', false)
            ->assertDontSee('facebook.com/sharer', false);
    }
}
