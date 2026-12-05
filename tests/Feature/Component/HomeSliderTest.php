<?php

namespace Tests\Feature\Component;

use App\Models\Article;
use App\Models\HpSlider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestView;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

class HomeSliderTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->flushSettingsCache();
    }

    protected function tearDown(): void
    {
        $this->flushSettingsCache();

        parent::tearDown();
    }

    #[Test]
    public function each_ken_burns_slide_carries_its_own_counter(): void
    {
        HpSlider::factory()->count(3)->create();

        $html = (string) $this->renderSlider('ken-burns', Article::factory()->create(['slug' => 'home']));

        $this->assertMatchesRegularExpression('/<section[^>]*>.*01 — 03.*<\/section>\s*<section[^>]*>.*02 — 03.*<\/section>\s*<section[^>]*>.*03 — 03.*<\/section>/s', $html);
    }

    #[Test]
    public function a_single_ken_burns_slide_has_no_counter(): void
    {
        HpSlider::factory()->create();

        $this->renderSlider('ken-burns', Article::factory()->create(['slug' => 'home']))
            ->assertDontSee('01 — 01');
    }

    #[Test]
    #[TestWith(['ken-burns'])]
    #[TestWith(['swiper'])]
    public function every_slide_links_the_home_video_when_there_is_one(string $type): void
    {
        HpSlider::factory()->count(2)->create();
        $home = Article::factory()->create(['slug' => 'home', 'video' => 'intro.mp4']);

        $html = (string) $this->renderSlider($type, $home);

        $this->assertSame(2, substr_count($html, 'href="'.$home->getVideoUrl().'"'));
        $this->assertSame(2, substr_count($html, 'Watch the video'));
    }

    #[Test]
    #[TestWith(['ken-burns'])]
    #[TestWith(['swiper'])]
    public function no_video_button_without_a_home_video(string $type): void
    {
        HpSlider::factory()->count(2)->create();

        $this->renderSlider($type, Article::factory()->create(['slug' => 'home', 'video' => null]))
            ->assertDontSee('Watch the video');
    }

    private function renderSlider(string $type, Article $home): TestView
    {
        $this->createSetting('HP_SLIDER_TYPE', $type);

        return $this->blade("<x-website.slider.{$type} :article=\"\$article\" />", ['article' => $home]);
    }
}
