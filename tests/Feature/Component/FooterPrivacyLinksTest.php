<?php

namespace Tests\Feature\Component;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestView;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

class FooterPrivacyLinksTest extends TestCase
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
    public function it_renders_iubenda_privacy_and_cookie_links_when_configured(): void
    {
        $this->createSetting('iubenda_site', '123456');
        $this->createSetting('iubenda_code_en', '654321');

        $this->renderPrivacyLinks()
            ->assertSee('https://www.iubenda.com/privacy-policy/654321', false)
            ->assertSee('https://www.iubenda.com/privacy-policy/654321/cookie-policy', false)
            ->assertSee('iubenda-embed', false)
            ->assertDontSee('target="_blank"', false);
    }

    #[Test]
    public function it_renders_internal_privacy_and_cookie_links_as_fallback(): void
    {
        $this->renderPrivacyLinks()
            ->assertSee('href="/articles/3"', false)
            ->assertSee('href="/articles/20"', false)
            ->assertSee('target="_blank"', false)
            ->assertDontSee('iubenda-embed', false);
    }

    private function renderPrivacyLinks(): TestView
    {
        return $this->blade(
            '<x-website.partials.privacy-links :get-privacy-permalink="$getPrivacyPermalink" />',
            ['getPrivacyPermalink' => fn (int $id): string => "/articles/{$id}"],
        );
    }
}
