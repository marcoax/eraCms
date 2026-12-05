<?php

namespace Tests\Feature\Component;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

class IubendaBannerTest extends TestCase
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
    public function it_renders_iubenda_configuration_from_the_centralized_settings_api(): void
    {
        $this->createSetting('iubenda_site', '123456');
        $this->createSetting('iubenda_code_en', '654321');

        $this->view('website.partials.iubenda_banner')
            ->assertSee("siteId: '123456'", false)
            ->assertSee('cookiePolicyId: 654321', false);
    }

    #[Test]
    public function it_encodes_the_configuration_for_a_javascript_context(): void
    {
        $this->createSetting('iubenda_site', 'Studio&Co');
        $this->createSetting('iubenda_code_en', '654321');

        $this->view('website.partials.iubenda_banner')
            ->assertSee("siteId: 'Studio\\u0026Co'", false)
            ->assertDontSee('Studio&amp;Co', false);
    }
}
