<?php

namespace Tests\Feature\Website;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * An article with no translation in the current language must drop out of the
 * menu, not break it.
 *
 * The menu query filters on `is_active` and `top_menu` but not on the negotiated
 * language, while `nav_title` is a translated attribute typed `string`: an
 * article the current language cannot render used to reach the view and throw,
 * taking down every page that draws the navbar. The realistic way into
 * that state is adding a language to an already populated database.
 */
class MenuMissingTranslationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_article_without_a_translation_in_the_current_language_drops_out_of_the_menu(): void
    {
        $englishOnly = $this->menuArticle('English only');

        $this->app->setLocale('it');

        $html = $this->renderNavbar();

        $this->assertStringNotContainsString('English only', $html);
    }

    #[Test]
    public function its_translated_siblings_still_reach_the_menu(): void
    {
        $translated = $this->menuArticle('English title');
        $translated->translateOrNew('it')->title = 'Titolo italiano';
        $translated->save();

        $this->menuArticle('English only');

        $this->app->setLocale('it');

        $html = $this->renderNavbar();

        $this->assertStringContainsString('Titolo italiano', $html);
        $this->assertStringNotContainsString('English only', $html);
    }

    #[Test]
    public function a_child_without_a_translation_drops_out_of_its_dropdown(): void
    {
        $parent = $this->menuArticle('English parent');
        $parent->translateOrNew('it')->title = 'Genitore italiano';
        $parent->save();

        $child = $this->menuArticle('English child', $parent->id);

        $this->app->setLocale('it');

        $html = $this->renderNavbar();

        $this->assertStringContainsString('Genitore italiano', $html);
        $this->assertStringNotContainsString('English child', $html);
    }

    private function menuArticle(string $title, int $parentId = 0): Article
    {
        return Article::factory()->create([
            'title' => $title,
            'is_active' => 1,
            'top_menu' => 1,
            'parent_id' => $parentId,
        ]);
    }

    private function renderNavbar(): string
    {
        return (string) $this->blade('<x-website.partials.navbar :article="$article" />', ['article' => null]);
    }
}
