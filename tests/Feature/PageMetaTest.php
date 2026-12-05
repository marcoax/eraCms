<?php

namespace Tests\Feature;

use App\eraCms\SeoTools\PageMeta;
use App\Models\Article;
use Artesaos\SEOTools\Facades\SEOMeta;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PageMetaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function canonical_url_includes_allowed_query_strings(): void
    {
        $this->app->instance('request', Request::create('https://example.test/articles?page=2'));

        PageMeta::apply(Article::factory()->create());

        $this->assertSame('https://example.test/articles?page=2', SEOMeta::getCanonical());
    }

    #[Test]
    public function canonical_url_excludes_unrelated_query_strings(): void
    {
        $this->app->instance('request', Request::create('https://example.test/articles?utm_source=newsletter'));

        PageMeta::apply(Article::factory()->create());

        $this->assertSame('https://example.test/articles', SEOMeta::getCanonical());
    }

    #[Test]
    public function the_seo_title_wins_over_the_content_title(): void
    {
        PageMeta::apply(Article::factory()->create(['title' => 'Contatti', 'seo_title' => 'Scrivici']));

        $this->assertSame('Scrivici', SEOMeta::getTitleSession());
    }

    #[Test]
    public function an_empty_seo_title_falls_back_to_the_content_title(): void
    {
        PageMeta::apply(Article::factory()->create(['title' => 'Contatti', 'seo_title' => '']));

        $this->assertSame('Contatti', SEOMeta::getTitleSession());
    }

    #[Test]
    public function an_explicit_title_replaces_the_content_title_even_without_a_content(): void
    {
        PageMeta::apply(null, title: 'Password dimenticata');

        $this->assertSame('Password dimenticata', SEOMeta::getTitleSession());
    }

    #[Test]
    public function a_title_suffix_follows_the_configured_separator(): void
    {
        config(['seotools.meta.defaults.separator' => ' | ']);

        PageMeta::apply(Article::factory()->create(['title' => 'News']), titleSuffix: 'eventi');

        $this->assertSame('News | eventi', SEOMeta::getTitleSession());
    }

    #[Test]
    public function robots_noindex_is_written_for_a_content_that_asks_for_it(): void
    {
        PageMeta::apply(Article::factory()->create(['seo_no_index' => true]));

        $this->assertSame(['name', 'noindex'], SEOMeta::getMetatags()['robots']);
    }

    #[Test]
    public function robots_noindex_is_not_written_for_a_content_that_does_not_ask_for_it(): void
    {
        PageMeta::apply(Article::factory()->create(['seo_no_index' => false]));

        $this->assertArrayNotHasKey('robots', SEOMeta::getMetatags());
    }

    #[Test]
    #[TestWith(['Foo <</b>/script><img src=x onerror=alert(1)>', 'Foo'])]
    #[TestWith(['Foo </script x', 'Foo </script x'])]
    public function a_title_cannot_close_the_json_ld_script_block(string $title, string $expectedName): void
    {
        PageMeta::apply(Article::factory()->create(['title' => $title, 'seo_title' => '']));

        $openingTag = '<script type="application/ld+json">';
        $jsonLd = SEOTools::jsonLdMulti()->generate();

        $this->assertStringStartsWith($openingTag, $jsonLd);
        $this->assertStringEndsWith('</script>', $jsonLd);

        $json = substr($jsonLd, strlen($openingTag), -strlen('</script>'));

        $this->assertStringNotContainsStringIgnoringCase('</script', $json);
        $this->assertSame($expectedName, json_decode($json, true)['name']);
    }
}
