<?php

namespace Tests\Feature\Website;

use App\eraCms\Domain\Website\NavigationMenuType;
use App\Models\Article;
use App\Models\Setting;
use App\Models\Social;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The Slide Menu keeps every link behind the hamburger, in a drawer sliding in from the right.
 */
class SlideMenuNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::store('file')->flush();
        Setting::create(['domain' => 'website', 'key' => 'MENU_TYPE', 'value' => NavigationMenuType::Slide->value]);
        Cache::store('file')->flush();
    }

    #[Test]
    public function the_links_live_in_the_panel_and_not_in_the_bar(): void
    {
        Article::factory()->create(['is_active' => 1, 'top_menu' => 1, 'parent_id' => 0]);

        $html = $this->renderNavbar();
        [$bar, $panel] = $this->splitAtPanel($html);

        $this->assertStringContainsString('id="slide-menu-toggle"', $bar);
        $this->assertStringNotContainsString('nav-item', $bar);
        $this->assertStringContainsString('nav-item', $panel);
    }

    #[Test]
    public function the_hamburger_is_visible_at_every_width(): void
    {
        $html = $this->renderNavbar();

        $this->assertMatchesRegularExpression('/<button[^>]*id="slide-menu-toggle"(?![^>]*md:hidden)/', $html);
    }

    #[Test]
    public function the_drawer_has_its_own_close_button_since_it_covers_the_hamburger(): void
    {
        [, $panel] = $this->splitAtPanel($this->renderNavbar());

        $this->assertMatchesRegularExpression('/<button[^>]*data-slide-menu-close[^>]*aria-label="Close"/s', $panel);
    }

    #[Test]
    public function the_bar_carries_the_scroll_state_class_and_the_two_image_logo(): void
    {
        $html = $this->renderNavbar();

        $this->assertStringContainsString('class="navbar slide-menu', $html);
        $this->assertStringContainsString('id="logo"', $html);
        $this->assertStringContainsString('id="logo_bianco"', $html);
    }

    #[Test]
    public function published_social_links_are_in_the_panel(): void
    {
        Social::factory()->create(['is_active' => 1, 'title' => 'Instagram']);

        [, $panel] = $this->splitAtPanel($this->renderNavbar());

        $this->assertStringContainsString('nav-item nav-social', $panel);
        $this->assertStringContainsString('Instagram', $panel);
    }

    private function renderNavbar(): string
    {
        return (string) $this->blade('<x-website.partials.navbar :article="$article" />', ['article' => null]);
    }

    /**
     * @return array{0: string, 1: string} the bar markup and the panel markup
     */
    private function splitAtPanel(string $html): array
    {
        $parts = explode('id="slide-menu-panel"', $html, 2);

        $this->assertCount(2, $parts, 'the slide menu panel is missing');

        return $parts;
    }
}
