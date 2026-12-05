<?php

namespace Tests\Feature\Website;

use App\Models\Article;
use App\Models\HpSlider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

/**
 * The homepage hero is always the Swiper slider. A home article with a video
 * adds a "watch the video" button to every slide instead of replacing the
 * slider with a background video.
 */
class HomePageTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        $this->flushSettingsCache();
        $this->createSetting('HP_SLIDER_TYPE', 'swiper');
        HpSlider::factory()->count(2)->create();
        foreach ([2, 13, 26] as $pageTheHomeTemplateReads) {
            Article::factory()->create(['id' => $pageTheHomeTemplateReads]);
        }
    }

    protected function tearDown(): void
    {
        $this->flushSettingsCache();

        parent::tearDown();
    }

    #[Test]
    public function a_home_video_adds_the_video_button_to_every_swiper_slide(): void
    {
        $home = Article::factory()->create(['slug' => 'home', 'video' => 'intro.mp4']);

        $html = $this->get('/')->assertOk()->assertSee('swiper header-carousel', false)->getContent();

        $this->assertSame(2, substr_count((string) $html, 'href="'.$home->getVideoUrl().'"'));
        $this->assertStringNotContainsString('<video', (string) $html);
    }

    #[Test]
    public function without_a_home_video_the_swiper_has_no_video_button(): void
    {
        Article::factory()->create(['slug' => 'home', 'video' => null]);

        $this->get('/')
            ->assertOk()
            ->assertSee('swiper header-carousel', false)
            ->assertDontSee(trans('website.watch_video'));
    }
}
