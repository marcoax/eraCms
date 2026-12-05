<?php

namespace Tests\Unit;

use App\eraCms\Translatable\SecondaryLocales;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SecondaryLocalesTest extends TestCase
{
    #[Test]
    public function the_application_default_is_not_a_secondary_locale(): void
    {
        config(['app.locale' => 'en', 'app.locales' => ['en' => 'English', 'it' => 'Italiano', 'de' => 'Deutsch']]);

        $this->assertSame(['it' => 'Italiano', 'de' => 'Deutsch'], SecondaryLocales::all());
    }

    #[Test]
    public function a_single_locale_installation_has_none(): void
    {
        config(['app.locale' => 'en', 'app.locales' => ['en' => 'English']]);

        $this->assertSame([], SecondaryLocales::all());
    }
}
