<?php

namespace Tests\Feature;

use App\eraCms\Tools\Features;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

class IubendaFeaturesTest extends TestCase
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
    public function iubenda_is_enabled_when_site_and_localized_policy_are_configured(): void
    {
        $this->createSetting('iubenda_site', '123456');
        $this->createSetting('iubenda_code_it', '654321');

        $this->assertTrue(Features::hasIubenda('it'));
        $this->assertSame('123456', Features::getIubendaSite());
        $this->assertSame('654321', Features::getIubendaCode('it'));
    }

    #[Test]
    public function iubenda_is_disabled_without_a_site_id(): void
    {
        $this->createSetting('iubenda_code_it', '654321');

        $this->assertFalse(Features::hasIubenda('it'));
    }

    #[Test]
    public function iubenda_is_disabled_without_a_policy_for_the_current_locale(): void
    {
        $this->createSetting('iubenda_site', '123456');
        $this->createSetting('iubenda_code_it', '654321');

        $this->assertFalse(Features::hasIubenda('en'));
    }
}
