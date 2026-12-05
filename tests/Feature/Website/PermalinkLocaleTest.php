<?php

namespace Tests\Feature\Website;

use App\eraCms\SeoTools\MissingRoutePatternException;
use App\eraCms\SeoTools\RoutePattern;
use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PermalinkLocaleTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_permalink_asked_for_another_locale_carries_that_locales_prefix(): void
    {
        $article = Article::factory()->create();
        $article->translateOrNew('it')->title = 'Contatti';
        $article->translateOrNew('it')->slug = 'contatti';
        $article->translateOrNew('en')->title = 'Contacts';
        $article->translateOrNew('en')->slug = 'contacts';
        $article->save();

        LaravelLocalization::setLocale('it');

        $this->assertStringEndsWith('/en/contacts', $article->getPermalink('en'));
        $this->assertStringEndsWith('/it/contatti', $article->getPermalink('it'));
    }

    #[Test]
    public function a_route_pattern_fills_its_placeholders_for_the_locale_it_is_asked_for(): void
    {
        $this->assertSame('prodotti/sedie', RoutePattern::resolve('category', 'it', ['category' => 'sedie']));
        $this->assertSame('products/chairs', RoutePattern::resolve('category', 'en', ['category' => 'chairs']));
    }

    #[Test]
    public function a_missing_route_pattern_is_an_error_not_a_path(): void
    {
        $this->expectException(MissingRoutePatternException::class);

        RoutePattern::resolve('there-is-no-such-content', 'it');
    }
}
