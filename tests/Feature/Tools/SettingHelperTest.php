<?php

namespace Tests\Feature\Tools;

use App\eraCms\Tools\SettingHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

class SettingHelperTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    protected function tearDown(): void
    {
        $this->flushSettingsCache();

        parent::tearDown();
    }

    #[Test]
    public function reading_the_setting_named_value_before_all_settings_keeps_both_reads_intact(): void
    {
        $this->createSetting('value', 'blu');

        $this->assertSame('blu', SettingHelper::getOption('value'));
        $this->assertSame('blu', SettingHelper::all()->get('value'));
    }

    #[Test]
    public function reading_all_settings_before_the_setting_named_value_keeps_both_reads_intact(): void
    {
        $this->createSetting('value', 'blu');

        $this->assertSame('blu', SettingHelper::all()->get('value'));
        $this->assertSame('blu', SettingHelper::getOption('value'));
    }
}
