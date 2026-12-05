<?php

namespace Tests\Feature\Component;

use Tests\TestCase;

class UiIconComponentTest extends TestCase
{
    public function test_it_renders_a_font_awesome_icon_by_default(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $this->blade('<x-ui.icon name="user" />')
            ->assertSee('<i class="fa-solid fa-user"></i>', false);
    }

    public function test_it_renders_a_fontello_icon(): void
    {
        config(['eraCms.website.option.icons' => 'fontello']);

        $this->blade('<x-ui.icon name="user" />')
            ->assertSee('<i class="icon-user"></i>', false);
    }

    public function test_it_renders_a_material_icon_with_the_name_as_content(): void
    {
        config(['eraCms.website.option.icons' => 'mi']);

        $this->blade('<x-ui.icon name="user" />')
            ->assertSee('<i class="material-icons">user</i>', false);
    }

    public function test_it_renders_a_material_design_icon(): void
    {
        config(['eraCms.website.option.icons' => 'mdi']);

        $this->blade('<x-ui.icon name="user" />')
            ->assertSee('<i class="mdi mdi-user"></i>', false);
    }

    public function test_the_set_attribute_overrides_the_configured_set(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $this->blade('<x-ui.icon name="user" set="mdi" />')
            ->assertSee('<i class="mdi mdi-user"></i>', false);
    }

    public function test_it_renders_a_stacked_icon_for_two_names(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $html = $this->blade('<x-ui.icon name="circle,user" />');

        $html->assertSee('<span class="fa-stack">', false);
        $html->assertSee('<i class="fa-solid fa-circle fa-stack-2x"></i>', false);
        $html->assertSee('<i class="fa-solid fa-user fa-stack-1x fa-inverse"></i>', false);
    }

    public function test_external_classes_are_merged_with_the_component_classes(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $this->blade('<x-ui.icon name="user" class="text-danger" />')
            ->assertSee('<i class="fa-solid fa-user text-danger"></i>', false);
    }

    public function test_external_classes_are_merged_on_a_stacked_icon(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $this->blade('<x-ui.icon name="circle,user" class="text-danger" />')
            ->assertSee('<span class="fa-stack text-danger">', false);
    }

    public function test_the_variant_replaces_the_solid_style(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $this->blade('<x-ui.icon name="github" variant="brands" />')
            ->assertSee('<i class="fa-brands fa-github"></i>', false)
            ->assertDontSee('fa-solid', false);
    }

    public function test_the_variant_styles_only_the_foreground_of_a_stacked_icon(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $html = $this->blade('<x-ui.icon name="square,facebook" variant="brands" />');

        $html->assertSee('<i class="fa-solid fa-square fa-stack-2x"></i>', false);
        $html->assertSee('<i class="fa-brands fa-facebook fa-stack-1x fa-inverse"></i>', false);
    }

    public function test_the_variant_is_ignored_by_the_other_sets(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $this->blade('<x-ui.icon name="user" set="mdi" variant="brands" />')
            ->assertSee('<i class="mdi mdi-user"></i>', false);
    }

    public function test_a_hostile_name_is_escaped(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $html = $this->blade('<x-ui.icon :name="$name" />', [
            'name' => 'user"><script>alert(1)</script><i class="',
        ]);

        $html->assertDontSee('<script>alert(1)</script>', false);
        $html->assertSee('&lt;script&gt;', false);
    }

    public function test_hostile_classes_are_escaped(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $html = $this->blade('<x-ui.icon name="user" :class="$class" />', [
            'class' => '"><script>alert(1)</script>',
        ]);

        $html->assertDontSee('<script>alert(1)</script>', false);
    }
}
