<?php

namespace Tests\Feature\Component;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The footer link columns are managed from the admin: "Site" lists the
 * published pages flagged `top_menu`, "Support" those flagged `footer_menu`.
 */
class FooterMenuColumnsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function each_column_lists_the_published_pages_carrying_its_flag(): void
    {
        Article::factory()->create(['title' => 'About us', 'menu_title' => null, 'top_menu' => 1, 'footer_menu' => 0, 'sort' => 1]);
        Article::factory()->create(['title' => 'Shipping', 'menu_title' => null, 'top_menu' => 0, 'footer_menu' => 1, 'sort' => 2]);
        Article::factory()->create(['title' => 'Returns', 'menu_title' => null, 'top_menu' => 0, 'footer_menu' => 1, 'sort' => 3]);
        Article::factory()->create(['title' => 'Draft help', 'menu_title' => null, 'footer_menu' => 1, 'is_active' => 0]);
        Article::factory()->create(['title' => 'Unflagged', 'menu_title' => null, 'top_menu' => 0, 'footer_menu' => 0]);

        $this->blade('<x-website.partials.footer />')
            ->assertSeeInOrder(['Site', 'About us', 'Support', 'Shipping', 'Returns'])
            ->assertDontSee('Draft help')
            ->assertDontSee('Unflagged');
    }

    #[Test]
    public function a_column_without_pages_is_not_rendered(): void
    {
        Article::factory()->create(['title' => 'Shipping', 'menu_title' => null, 'top_menu' => 0, 'footer_menu' => 1]);

        $this->blade('<x-website.partials.footer />')
            ->assertSee('Shipping')
            ->assertDontSee('footer-menu-site', false)
            ->assertSee('footer-menu-support', false);
    }

    #[Test]
    public function no_column_is_rendered_when_footer_menus_are_switched_off(): void
    {
        config(['eraCms.website.option.navigation.footer_menus' => false]);
        Article::factory()->create(['title' => 'About us', 'menu_title' => null, 'top_menu' => 1, 'footer_menu' => 0]);
        Article::factory()->create(['title' => 'Shipping', 'menu_title' => null, 'top_menu' => 0, 'footer_menu' => 1]);

        $this->blade('<x-website.partials.footer />')
            ->assertDontSee('footer-menus', false)
            ->assertDontSee('About us')
            ->assertDontSee('Shipping');
    }

    #[Test]
    public function a_footer_link_goes_where_the_navbar_link_goes(): void
    {
        Article::factory()->create(['title' => 'Partner', 'menu_title' => null, 'top_menu' => 1, 'link' => 'https://partner.example.com']);

        $this->blade('<x-website.partials.footer />')
            ->assertSee('href="https://partner.example.com"', false);
    }
}
