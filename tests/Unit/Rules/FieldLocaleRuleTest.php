<?php

namespace Tests\Unit\Rules;

use App\eraCms\Rules\FieldLocale;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FieldLocaleRuleTest extends TestCase
{
    #[Test]
    public function it_passes_when_all_other_locale_fields_are_filled(): void
    {
        app()->setLocale('it');
        config(['app.locales' => ['it' => 'Italiano', 'en' => 'English']]);

        $this->app->instance('request', Request::create('/', 'POST', [
            'title' => 'Titolo IT',
            'title_en' => 'Title EN',
        ]));

        $rule = new FieldLocale;
        $failed = false;

        $rule->validate('title', 'Titolo IT', function () use (&$failed) {
            $failed = true;
        });

        $this->assertFalse($failed);
    }

    #[Test]
    public function it_fails_when_other_locale_field_is_empty(): void
    {
        app()->setLocale('it');
        config(['app.locales' => ['it' => 'Italiano', 'en' => 'English']]);

        $this->app->instance('request', Request::create('/', 'POST', [
            'title' => 'Titolo IT',
            'title_en' => '',
        ]));

        $rule = new FieldLocale;
        $message = null;

        $rule->validate('title', 'Titolo IT', function ($msg) use (&$message) {
            $message = $msg;
        });

        $this->assertNotNull($message);
        $this->assertStringContainsString(':attribute', $message);
    }

    #[Test]
    public function it_fails_when_other_locale_field_is_missing(): void
    {
        app()->setLocale('it');
        config(['app.locales' => ['it' => 'Italiano', 'en' => 'English']]);

        $this->app->instance('request', Request::create('/', 'POST', [
            'title' => 'Titolo IT',
        ]));

        $rule = new FieldLocale;
        $failed = false;

        $rule->validate('title', 'Titolo IT', function () use (&$failed) {
            $failed = true;
        });

        $this->assertTrue($failed);
    }

    #[Test]
    public function it_passes_when_only_one_locale_configured(): void
    {
        app()->setLocale('it');
        config(['app.locales' => ['it' => 'Italiano']]);

        $this->app->instance('request', Request::create('/', 'POST', [
            'title' => 'Titolo IT',
        ]));

        $rule = new FieldLocale;
        $failed = false;

        $rule->validate('title', 'Titolo IT', function () use (&$failed) {
            $failed = true;
        });

        $this->assertFalse($failed);
    }

    #[Test]
    public function it_passes_with_multiple_locales_all_filled(): void
    {
        app()->setLocale('it');
        config(['app.locales' => ['it' => 'Italiano', 'en' => 'English', 'de' => 'Deutsch']]);

        $this->app->instance('request', Request::create('/', 'POST', [
            'title' => 'Titolo IT',
            'title_en' => 'Title EN',
            'title_de' => 'Titel DE',
        ]));

        $rule = new FieldLocale;
        $failed = false;

        $rule->validate('title', 'Titolo IT', function () use (&$failed) {
            $failed = true;
        });

        $this->assertFalse($failed);
    }

    #[Test]
    public function it_fails_when_one_of_multiple_locales_is_empty(): void
    {
        app()->setLocale('it');
        config(['app.locales' => ['it' => 'Italiano', 'en' => 'English', 'de' => 'Deutsch']]);

        $this->app->instance('request', Request::create('/', 'POST', [
            'title' => 'Titolo IT',
            'title_en' => 'Title EN',
            'title_de' => '',
        ]));

        $rule = new FieldLocale;
        $failed = false;

        $rule->validate('title', 'Titolo IT', function () use (&$failed) {
            $failed = true;
        });

        $this->assertTrue($failed);
    }
}
