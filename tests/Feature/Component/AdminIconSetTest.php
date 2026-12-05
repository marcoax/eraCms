<?php

namespace Tests\Feature\Component;

use App\eraCms\Tools\IconSet;
use App\View\Components\Ui\Icon;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AdminIconSetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'eraCms.website.option.icons' => 'mi',
            'eraCms.admin.option.icons' => 'fa',
        ]);
    }

    public function test_it_resolves_the_website_set_outside_an_admin_surface(): void
    {
        $this->blade('<x-ui.icon name="user" />')
            ->assertSee('<i class="material-icons">user</i>', false);
    }

    public function test_it_resolves_the_admin_set_once_the_admin_surface_is_declared(): void
    {
        app(IconSet::class)->useAdmin();

        $this->blade('<x-ui.icon name="user" />')
            ->assertSee('<i class="fa-solid fa-user"></i>', false);
    }

    public function test_a_set_passed_by_the_caller_wins_over_both_keys(): void
    {
        app(IconSet::class)->useAdmin();

        $this->blade('<x-ui.icon name="user" set="mdi" />')
            ->assertSee('<i class="mdi mdi-user"></i>', false);
    }

    public function test_the_admin_set_is_independent_from_the_website_key(): void
    {
        app(IconSet::class)->useAdmin();
        config(['eraCms.website.option.icons' => 'mdi']);

        $this->blade('<x-ui.icon name="user" />')
            ->assertSee('<i class="fa-solid fa-user"></i>', false);
    }

    public function test_the_website_set_is_independent_from_the_admin_key(): void
    {
        config(['eraCms.admin.option.icons' => 'mdi']);

        $this->blade('<x-ui.icon name="user" />')
            ->assertSee('<i class="material-icons">user</i>', false);
    }

    public function test_it_resolves_the_admin_set_when_the_component_is_rendered_from_php(): void
    {
        app(IconSet::class)->useAdmin();

        $this->assertSame(
            '<i class="fa-solid fa-check"></i>',
            trim(Blade::renderComponent(new Icon('check'))),
        );
    }

    public function test_it_defaults_to_the_website_set_when_no_surface_is_declared(): void
    {
        $this->assertSame('mi', app(IconSet::class)->current());
    }

    public function test_the_password_reset_page_renders_the_admin_set(): void
    {
        $this->followingRedirects()
            ->from(route('admin_forgot'))
            ->post(route('admin_send_reset'), ['email' => 'not-an-email'])
            ->assertOk()
            ->assertSee('fa-solid fa-times-circle', false)
            ->assertDontSee('material-icons', false);
    }

    public function test_the_login_page_renders_the_admin_set(): void
    {
        $this->followingRedirects()
            ->from(route('admin_login'))
            ->post(route('admin_login'), ['email' => 'not-an-email', 'password' => ''])
            ->assertOk()
            ->assertSee('fa-solid fa-times-circle', false)
            ->assertDontSee('material-icons', false);
    }
}
