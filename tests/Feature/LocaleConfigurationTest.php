<?php

namespace Tests\Feature;

use App\eraCms\Translatable\Locales;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * `app.locales` is the single source of truth for the languages this
 * installation serves. `translatable.locales` must not drift from it: a locale
 * missing there is silently not routed into the translation tables.
 */
class LocaleConfigurationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_locales_helper_is_shared_between_container_resolutions(): void
    {
        $locales = app(Locales::class);

        $this->assertSame($locales, app(Locales::class));
    }

    #[Test]
    public function the_translatable_locales_match_the_application_locales(): void
    {
        $this->assertSame(
            array_keys(config('app.locales')),
            config('translatable.locales'),
        );
    }

    #[Test]
    public function every_application_locale_can_be_filled_as_a_translation(): void
    {
        foreach (array_keys(config('app.locales')) as $locale) {
            $news = News::factory()->create([
                $locale => ['title' => "Title {$locale}", 'created_by' => 1, 'update_by' => 1],
            ]);

            $this->assertSame(
                "Title {$locale}",
                $news->translate($locale)?->title,
                "The [{$locale}] locale was not routed into the translations table.",
            );
        }
    }
}
