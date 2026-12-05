<?php

namespace Tests\Feature\Website;

use App\eraCms\Domain\Website\Decorator\HtmlMenu;
use App\eraCms\Domain\Website\NavigationMenuType;
use App\Models\Article;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Each Navigation Menu Type renders the main links through its own views (ADR-0002).
 */
class NavigationLinkMarkupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::store('file')->flush();
    }

    #[Test]
    public function the_slide_menu_renders_its_own_link_views(): void
    {
        $this->givenMenuType(NavigationMenuType::Slide);
        $this->givenAMenuWithAChild();

        $this->assertEqualsCanonicalizing(
            ['website.navbar.slide_item', 'website.navbar.slide_dropdown'],
            $this->renderMainLinks()
        );
    }

    #[Test]
    public function the_default_menu_renders_its_own_link_views(): void
    {
        $this->givenMenuType(NavigationMenuType::Default);
        $this->givenAMenuWithAChild();

        $this->assertEqualsCanonicalizing(
            ['website.navbar.item', 'website.navbar.dropdown'],
            $this->renderMainLinks()
        );
    }

    #[Test]
    public function the_fullscreen_menu_renders_its_own_link_views(): void
    {
        $this->givenMenuType(NavigationMenuType::Fullscreen);
        $this->givenAMenuWithAChild();

        $this->assertEqualsCanonicalizing(
            ['website.navbar.overlay_item', 'website.navbar.overlay_dropdown'],
            $this->renderMainLinks()
        );
    }

    #[Test]
    public function the_slide_menu_marks_the_current_child_as_active(): void
    {
        $this->givenMenuType(NavigationMenuType::Slide);
        $child = $this->givenAMenuWithAChild();

        $html = HtmlMenu::getArticlesLinks($child);

        $this->assertStringContainsString('nav-link-dropdown active', $html);
    }

    #[Test]
    public function the_default_menu_marks_the_current_child_as_active(): void
    {
        $this->givenMenuType(NavigationMenuType::Default);
        $child = $this->givenAMenuWithAChild();

        $html = HtmlMenu::getArticlesLinks($child);

        $this->assertStringContainsString('nav-link-dropdown active', $html);
    }

    #[Test]
    public function the_default_menu_keeps_the_parent_active_on_a_child_page(): void
    {
        $this->givenMenuType(NavigationMenuType::Default);
        $child = $this->givenAMenuWithAChild();

        $html = HtmlMenu::getArticlesLinks($child);

        $this->assertMatchesRegularExpression('/id="dd_'.$child->parent->slug.'"[^>]*class="[^"]*active/s', $html);
    }

    /**
     * A container promising menu semantics its children do not implement announces
     * worse than no ARIA at all, so the sub-menus stay plain lists of links.
     */
    #[Test]
    #[DataProvider('menuTypes')]
    public function no_menu_type_promises_menu_semantics_it_does_not_implement(NavigationMenuType $type): void
    {
        $this->givenMenuType($type);
        $child = $this->givenAMenuWithAChild();

        $html = HtmlMenu::getArticlesLinks($child);

        $this->assertStringNotContainsString('role="menu"', $html);
        $this->assertStringNotContainsString('role="menuitem"', $html);
    }

    /**
     * @return array<string, array{NavigationMenuType}>
     */
    public static function menuTypes(): array
    {
        return array_combine(
            array_column(NavigationMenuType::cases(), 'value'),
            array_map(fn (NavigationMenuType $type): array => [$type], NavigationMenuType::cases())
        );
    }

    private function givenMenuType(NavigationMenuType $type): void
    {
        Setting::create(['domain' => 'website', 'key' => 'MENU_TYPE', 'value' => $type->value]);
        Cache::store('file')->flush();
    }

    /**
     * @return Article the child of the first top level item
     */
    private function givenAMenuWithAChild(): Article
    {
        $parent = Article::factory()->create(['is_active' => 1, 'top_menu' => 1, 'parent_id' => 0, 'sort' => 1]);
        $child = Article::factory()->create(['is_active' => 1, 'top_menu' => 1, 'parent_id' => $parent->id, 'sort' => 2]);
        Article::factory()->create(['is_active' => 1, 'top_menu' => 1, 'parent_id' => 0, 'sort' => 3]);

        return $child;
    }

    /**
     * @return array<int, string> the names of the views the links were rendered with
     */
    private function renderMainLinks(): array
    {
        $rendered = [];

        View::composer('website.navbar.*', function ($view) use (&$rendered) {
            $rendered[] = $view->name();
        });

        HtmlMenu::getArticlesLinks(null);

        return array_values(array_unique($rendered));
    }
}
