<?php

namespace Tests\Feature\Component;

use App\Models\Article;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BaseWidgetTest extends TestCase
{
    #[Test]
    public function about_renders_nothing_without_a_published_article(): void
    {
        $view = $this->blade('<x-website.home.about :item="$item" class="home_about" />', ['item' => null]);

        $this->assertSame('', trim((string) $view));
    }

    #[Test]
    public function about_renders_the_supplied_article(): void
    {
        $article = Article::factory()->make(['title' => 'About our company', 'description' => 'Our company story']);

        $this->blade('<x-website.home.about :item="$item" class="home_about" />', ['item' => $article])
            ->assertSee('About our company')
            ->assertSee('Our company story');
    }

    #[Test]
    public function button_can_render_a_route_without_an_article(): void
    {
        $this->blade('<x-website.ui.button route="login" label="Sign in" />')
            ->assertSee('Sign in');
    }
}
