<?php

namespace Tests\Feature\Website;

use App\eraCms\Domain\Website\NavigationMenuType;
use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

/**
 * The navbar, the main links and the body class of a page all follow the same Navigation Menu Type.
 */
class ActiveNavigationMenuTypeTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    /** @var list<string> */
    private array $renderedViews = [];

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
    #[DataProvider('menuTypes')]
    public function a_page_renders_the_configured_menu_type_everywhere(NavigationMenuType $type): void
    {
        $this->assertPageRendersMenuType($type, $type->value);
    }

    #[Test]
    public function a_page_renders_the_default_menu_when_the_setting_is_missing(): void
    {
        $this->assertPageRendersMenuType(NavigationMenuType::Default, null);
    }

    #[Test]
    #[DataProvider('invalidSettings')]
    public function a_page_falls_back_to_the_default_menu_when_the_setting_is_invalid(string $value): void
    {
        $this->assertPageRendersMenuType(NavigationMenuType::Default, $value);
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

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSettings(): array
    {
        return [
            'empty' => [''],
            'unknown' => ['pppppp'],
            'wrong case' => ['Slide'],
        ];
    }

    private function assertPageRendersMenuType(NavigationMenuType $type, ?string $setting): void
    {
        $this->refreshApplicationForWebsiteUri('/en/faq');
        if ($setting !== null) {
            $this->createSetting('MENU_TYPE', $setting);
        }
        Article::factory()->create(['slug' => 'faq']);
        Article::factory()->create(['is_active' => 1, 'top_menu' => 1, 'parent_id' => 0]);
        View::composer('*', function ($view): void {
            $this->renderedViews[] = $view->name();
        });

        $response = $this->get('/en/faq')->assertOk();

        $this->assertContains('components.website.partials.navigation.'.$type->value, $this->renderedViews);
        $this->assertContains($this->linkItemView($type), $this->renderedViews);
        $this->assertMatchesRegularExpression('/<body class="[^"]*\b'.$type->value.'\b/', $response->getContent());
    }

    private function linkItemView(NavigationMenuType $type): string
    {
        return match ($type) {
            NavigationMenuType::Default => 'website.navbar.item',
            NavigationMenuType::Slide => 'website.navbar.slide_item',
            NavigationMenuType::Fullscreen => 'website.navbar.overlay_item',
        };
    }
}
