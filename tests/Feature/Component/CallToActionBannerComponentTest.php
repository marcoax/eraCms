<?php

namespace Tests\Feature\Component;

use App\Models\Article;
use App\View\Components\Website\Partials\CallToActionBanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CallToActionBannerComponentTest extends TestCase
{
    use RefreshDatabase;

    public function test_component_renders_with_published_article(): void
    {
        $article = Article::factory()->create([
            'is_active' => 1,
            'link' => '/test-link',
        ]);

        $html = $this->blade('<x-website.partials.call-to-action-banner :article-id="$articleId" />', [
            'articleId' => $article->id,
        ]);

        $html->assertSee('page-banner-info', false);
        $html->assertSee('background-overlay-black', false);
    }

    public function test_component_handles_non_existent_article_gracefully(): void
    {
        $component = new CallToActionBanner(999);
        $result = $component->render();

        // Component returns empty string for non-existent articles
        $this->assertSame('', $result);
    }
}
