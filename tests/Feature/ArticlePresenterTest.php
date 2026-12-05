<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Example;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ArticlePresenterTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[DataProvider('presentationValues')]
    public function presentation_properties_preserve_their_values(string $property, array $attributes, string $expected): void
    {
        $article = Article::factory()->make(array_merge([
            'title' => 'Page title',
            'menu_title' => '',
            'seo_title' => '',
            'slug' => 'guide',
            'link' => '',
        ], $attributes));

        $value = $article->{$property};

        $this->assertSame($expected, $value);
    }

    /** @return array<string, array{string, array<string, mixed>, string}> */
    public static function presentationValues(): array
    {
        return [
            'navigation menu title' => ['nav_title', ['menu_title' => 'Menu title'], 'Menu title'],
            'navigation page title fallback' => ['nav_title', [], 'Page title'],
            'button menu title' => ['btn_title', ['menu_title' => 'Menu title', 'sub_title' => 'Button title'], 'Menu title'],
            'button sub_title fallback' => ['btn_title', ['sub_title' => 'Button title'], 'Button title'],
            'button empty fallback' => ['btn_title', [], ''],
            'explicit SEO title' => ['alt_seo_title', ['seo_title' => 'SEO title', 'menu_title' => 'Menu title'], 'SEO title'],
            'SEO menu title fallback' => ['alt_seo_title', ['menu_title' => 'Menu title'], 'Menu title'],
            'SEO page title fallback' => ['alt_seo_title', [], 'Page title'],
            'home navigation link' => ['nav_link', ['slug' => 'home', 'link' => 'https://example.com'], '/'],
            'external navigation link' => ['nav_link', ['link' => 'https://example.com/guide'], 'https://example.com/guide'],
            'breadcrumb color' => ['breadcrumb_color', ['color' => '#123abc'], 'background-color:#123abc'],
            'null breadcrumb color' => ['breadcrumb_color', ['color' => null], ''],
            'empty breadcrumb color' => ['breadcrumb_color', ['color' => ''], ''],
        ];
    }

    #[Test]
    public function only_the_configured_pages_are_featured_in_the_menu(): void
    {
        config(['eraCms.website.option.navigation.featured_page_ids' => [28]]);

        $this->assertTrue(Article::factory()->make(['id' => 28])->is_featured_in_menu);
        $this->assertFalse(Article::factory()->make(['id' => 2])->is_featured_in_menu);
    }

    #[Test]
    public function example_presentation_preserves_the_shared_presenter_values(): void
    {
        $example = Example::factory()->make([
            'title' => 'Example title',
            'seo_title' => '',
            'slug' => 'example-page',
            'link' => 'https://example.com',
            'color' => '#123abc',
        ]);

        $this->assertSame('Example title', $example->nav_title);
        $this->assertSame('', $example->btn_title);
        $this->assertSame('Example title', $example->alt_seo_title);
        $this->assertSame('nav-item-example-page', $example->nav_css_class);
        $this->assertSame('https://example.com', $example->nav_link);
        $this->assertSame('background-color:#123abc', $example->breadcrumb_color);
    }

    #[Test]
    public function an_internal_navigation_link_uses_the_article_permalink(): void
    {
        $article = Article::factory()->make(['slug' => 'guide', 'link' => '', 'parent_id' => 0]);
        $article->setRelation('parent', null);

        $link = $article->nav_link;

        $this->assertSame('/en/guide', parse_url($link, PHP_URL_PATH));
    }

    #[Test]
    public function translated_presentation_values_follow_the_current_locale_without_stale_results(): void
    {
        $article = Article::factory()->make([
            'title' => 'English title',
            'menu_title' => 'English menu',
            'seo_title' => 'English SEO',
            'slug' => 'guide',
            'link' => 'https://example.com',
        ]);
        $translation = $article->translateOrNew('it');
        $translation->title = 'Titolo italiano';
        $translation->menu_title = 'Menu italiano';
        $translation->seo_title = 'SEO italiano';
        $translation->slug = 'guida';
        config(['app.locale' => 'en']);

        $this->assertSame('English menu', $article->nav_title);
        $this->assertSame('English menu', $article->btn_title);
        $this->assertSame('English SEO', $article->alt_seo_title);
        $this->assertSame('nav-item-guide', $article->nav_css_class);

        app()->setLocale('it');

        $this->assertSame('Menu italiano', $article->nav_title);
        $this->assertSame('Menu italiano', $article->btn_title);
        $this->assertSame('SEO italiano', $article->alt_seo_title);
        $this->assertSame('nav-item-guida', $article->nav_css_class);

        $article->menu_title = '';
        $article->seo_title = '';
        $article->color = '#abcdef';

        $this->assertSame('Titolo italiano', $article->nav_title);
        $this->assertSame('Titolo italiano', $article->alt_seo_title);
        $this->assertSame('background-color:#abcdef', $article->breadcrumb_color);

        $article->color = null;

        $this->assertSame('', $article->breadcrumb_color);
    }
}
