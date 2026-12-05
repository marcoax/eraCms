<?php

namespace Tests\Feature\Website;

use App\Models\Social;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestView;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The navbar social list shares its data with the footer, so only its own
 * markup is asserted here: the widget test covers the published, sorted
 * list and the mail/to rules of `Social`.
 */
class NavbarSocialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::store('file')->flush();
    }

    #[Test]
    public function a_published_social_renders_as_a_brand_glyph_link(): void
    {
        Social::factory()->create(['is_active' => 1, 'icon' => 'github', 'link' => 'https://github.test/era', 'title' => 'Github']);

        $this->renderSocial()
            ->assertSee('href="https://github.test/era"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('<i class="fa-brands fa-github"></i>', false);
    }

    private function renderSocial(): TestView
    {
        return $this->blade('{!! HtmlMenu::getSocial() !!}');
    }
}
