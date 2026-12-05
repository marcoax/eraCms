<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\Dictionary\SeoLanguageStatus;
use App\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SeoLanguageStatusTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{?string, ?string, bool, string}> */
    public static function explicitSeoValues(): array
    {
        return [
            'missing' => [null, '', false, 'missing'],
            'whitespace' => [" \t\r\n", '  ', false, 'missing'],
            'unicode whitespace' => ["\u{00A0}\u{2003}\u{FEFF}", "\u{0085}", false, 'missing'],
            'title only' => ['Title', ' ', false, 'incomplete'],
            'description only' => ['', 'Description', false, 'incomplete'],
            'complete' => [' Title ', ' Description ', false, 'complete'],
            'over recommended length' => [str_repeat('a', 200), str_repeat('b', 500), false, 'complete'],
            'hidden empty' => ['', '', true, 'hidden'],
            'hidden complete' => ['Title', 'Description', true, 'hidden'],
        ];
    }

    #[Test]
    #[DataProvider('explicitSeoValues')]
    public function status_uses_only_the_explicit_seo_fields(?string $title, ?string $description, bool $hidden, string $expected): void
    {
        $faq = Faq::factory()->make(['title' => 'Content title', 'description' => 'Content description']);
        $faq->translateOrNew('en')->forceFill(['seo_title' => $title, 'seo_description' => $description, 'seo_no_index' => $hidden]);

        $this->assertSame($expected, SeoLanguageStatus::forRecord($faq, 'en')->value);
    }

    #[Test]
    public function translated_exclusion_affects_only_its_locale_and_toggling_restores_completion(): void
    {
        $faq = Faq::factory()->make();
        $faq->translateOrNew('en')->forceFill(['seo_title' => 'Title', 'seo_description' => 'Description', 'seo_no_index' => false]);
        $italian = $faq->translateOrNew('it')->forceFill(['seo_title' => '', 'seo_description' => '', 'seo_no_index' => true]);

        $this->assertSame(SeoLanguageStatus::COMPLETE, SeoLanguageStatus::forRecord($faq, 'en'));
        $this->assertSame(SeoLanguageStatus::HIDDEN, SeoLanguageStatus::forRecord($faq, 'it'));
        $italian->seo_no_index = false;
        $this->assertSame(SeoLanguageStatus::MISSING, SeoLanguageStatus::forRecord($faq, 'it'));
    }

    #[Test]
    public function shared_exclusion_hides_every_locale(): void
    {
        $faq = Faq::factory()->make();
        $faq->translatedAttributes = array_values(array_diff($faq->translatedAttributes, ['seo_no_index']));
        $faq->seo_no_index = true;

        $this->assertSame(SeoLanguageStatus::HIDDEN, SeoLanguageStatus::forRecord($faq, 'en'));
        $this->assertSame(SeoLanguageStatus::HIDDEN, SeoLanguageStatus::forRecord($faq, 'it'));
    }

    #[Test]
    public function missing_or_empty_translations_do_not_use_fallback_or_create_or_save_translations(): void
    {
        config(['translatable.use_fallback' => true, 'translatable.use_property_fallback' => true, 'translatable.fallback_locale' => 'en']);
        $faq = Faq::factory()->create();
        $faq->translateOrNew('en')->forceFill(['seo_title' => 'English SEO', 'seo_description' => 'English description', 'seo_no_index' => true]);
        $faq->save();
        $faq = $faq->fresh();
        $before = $faq->getTranslationsArray();

        $this->assertSame(SeoLanguageStatus::MISSING, SeoLanguageStatus::forRecord($faq, 'it'));
        $this->assertSame($before, $faq->getTranslationsArray());
        $this->assertSame($before, $faq->fresh()->getTranslationsArray());
        $faq->translateOrNew('it')->forceFill(['seo_title' => '', 'seo_description' => '', 'seo_no_index' => false]);
        $this->assertSame(SeoLanguageStatus::MISSING, SeoLanguageStatus::forRecord($faq, 'it'));
        app()->setLocale('it');
        $this->assertSame(SeoLanguageStatus::HIDDEN, SeoLanguageStatus::forRecord($faq, 'en'));
    }
}
