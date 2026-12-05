<?php

namespace Tests\Feature\Component;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestView;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

class PrivacyScriptsTest extends TestCase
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
    public function it_loads_the_iubenda_policies_when_iubenda_is_configured(): void
    {
        $this->createSetting('iubenda_site', '123456');
        $this->createSetting('iubenda_code_en', '654321');

        $this->renderPrivacyScripts()
            ->assertSee('cdn.iubenda.com/iubenda.js', false)
            ->assertDontSee('cookie-notice', false);
    }

    #[Test]
    public function it_falls_back_to_the_cookie_widget_when_iubenda_is_not_configured(): void
    {
        $this->renderPrivacyScripts()
            ->assertSee('cookie-notice', false)
            ->assertDontSee('cdn.iubenda.com/iubenda.js', false);
    }

    #[Test]
    public function it_falls_back_to_the_cookie_widget_without_a_site_id(): void
    {
        $this->createSetting('iubenda_code_en', '654321');

        $this->renderPrivacyScripts()
            ->assertSee('cookie-notice', false)
            ->assertDontSee('cdn.iubenda.com/iubenda.js', false);
    }

    #[Test]
    public function it_falls_back_to_the_cookie_widget_without_a_policy_for_the_current_locale(): void
    {
        $this->createSetting('iubenda_site', '123456');
        $this->createSetting('iubenda_code_it', '654321');

        $this->renderPrivacyScripts()
            ->assertSee('cookie-notice', false)
            ->assertDontSee('cdn.iubenda.com/iubenda.js', false);
    }

    private function renderPrivacyScripts(): TestView
    {
        return $this->view('website.partials.privacy_scripts');
    }
}
