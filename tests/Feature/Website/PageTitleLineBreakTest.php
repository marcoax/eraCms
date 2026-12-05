<?php

namespace Tests\Feature\Website;

use App\Models\Article;
use App\Models\Domain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A page title may carry a `<br>` typed in the CMS to break the heading. The
 * `<h1>` honours it; everything else in the title stays escaped, and the
 * breadcrumb, menu and `<title>` show the title without tags.
 */
class PageTitleLineBreakTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
    }

    #[Test]
    public function the_heading_breaks_the_line_and_the_breadcrumb_menu_and_title_carry_no_tags(): void
    {
        Article::factory()->create(['slug' => 'services', 'title' => 'Our<br>services', 'menu_title' => null]);

        $this->get('/services')
            ->assertOk()
            ->assertSee('<h1 class="page-title">Our<br>services</h1>', false)
            ->assertSee('<span aria-current="page" class="text-surface-inverse-foreground">Our services</span>', false)
            ->assertSee('<title>Our services', false)
            ->assertSee('>Our services</a>', false);
    }

    #[Test]
    public function any_other_markup_in_the_title_stays_escaped(): void
    {
        Article::factory()->create(['slug' => 'services', 'title' => 'Our<br/><script>alert(1)</script>services', 'menu_title' => null]);

        $this->get('/services')
            ->assertOk()
            ->assertSee('<h1 class="page-title">Our<br>&lt;script&gt;alert(1)&lt;/script&gt;services</h1>', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    #[Test]
    public function the_full_image_header_template_breaks_the_line_and_escapes_other_markup(): void
    {
        $template = Domain::factory()->create(['value' => 'template_full_image_header']);
        Article::factory()->create([
            'slug' => 'services',
            'title' => 'Our<br><script>alert(1)</script>services',
            'image' => 'hero.jpg',
            'template_id' => $template->id,
        ]);

        $this->get('/services')
            ->assertOk()
            ->assertSee('<p class="h1">Our<br>&lt;script&gt;alert(1)&lt;/script&gt;services</p>', false)
            ->assertSee('<h1 class="text-primary mb-0">Our<br>&lt;script&gt;alert(1)&lt;/script&gt;services</h1>', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    #[Test]
    public function the_parent_crumb_of_a_subpage_carries_no_tags(): void
    {
        $parent = Article::factory()->create(['slug' => 'company', 'title' => 'The<br>company']);
        Article::factory()->create(['slug' => 'team', 'title' => 'Team', 'parent_id' => $parent->id]);

        $this->get('/company/team')
            ->assertOk()
            ->assertSee('>The company</a>', false);
    }
}
