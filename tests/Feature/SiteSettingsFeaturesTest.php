<?php

namespace Tests\Feature;

use App\eraCms\Tools\Features;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

class SiteSettingsFeaturesTest extends TestCase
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
    public function a_configured_setting_is_reported_as_present_and_returned(): void
    {
        $this->createSetting('THEME_COLOR', '#ff0000');

        $this->assertTrue(Features::hasSetting('THEME_COLOR'));
        $this->assertSame('#ff0000', Features::getSetting('THEME_COLOR'));
    }

    #[Test]
    public function a_missing_setting_is_absent_and_falls_back_to_the_default(): void
    {
        $this->assertFalse(Features::hasSetting('MENU_TYPE'));
        $this->assertNull(Features::getSetting('MENU_TYPE'));
        $this->assertSame('default', Features::getSetting('MENU_TYPE', 'default'));
    }

    #[Test]
    public function an_empty_setting_is_absent_and_falls_back_to_the_default(): void
    {
        $this->createSetting('MENU_TYPE', '');

        $this->assertFalse(Features::hasSetting('MENU_TYPE'));
        $this->assertSame('default', Features::getSetting('MENU_TYPE', 'default'));
    }
}
