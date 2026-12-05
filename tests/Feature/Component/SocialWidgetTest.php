<?php

namespace Tests\Feature\Component;

use App\Models\Social;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestView;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The footer social list: published socials in `sort` order, one link each.
 */
class SocialWidgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::store('file')->flush();
    }

    #[Test]
    public function it_shows_only_the_published_socials_in_sort_order(): void
    {
        Social::factory()->create(['is_active' => 1, 'sort' => 2, 'link' => 'https://second.test']);
        Social::factory()->create(['is_active' => 0, 'sort' => 1, 'link' => 'https://hidden.test']);
        Social::factory()->create(['is_active' => 1, 'sort' => 1, 'link' => 'https://first.test']);

        $this->renderWidget()
            ->assertSeeInOrder(['href="https://first.test"', 'href="https://second.test"'], false)
            ->assertDontSee('hidden.test', false);
    }

    #[Test]
    public function an_email_link_opens_the_mail_client_in_the_same_tab(): void
    {
        Social::factory()->create(['is_active' => 1, 'link' => 'info@example.test']);

        $this->renderWidget()
            ->assertSee('href="mailto:info@example.test"', false)
            ->assertDontSee('target="_blank"', false);
    }

    #[Test]
    public function a_url_link_opens_unchanged_in_a_new_tab(): void
    {
        Social::factory()->create(['is_active' => 1, 'link' => 'https://instagram.test/era']);

        $this->renderWidget()
            ->assertSee('href="https://instagram.test/era"', false)
            ->assertSee('target="_blank"', false);
    }

    #[Test]
    public function a_hostile_link_is_escaped_and_opens_no_attribute(): void
    {
        Social::factory()->create(['is_active' => 1, 'link' => 'https://x.test/"onmouseover="alert(1)<script>']);

        $this->renderWidget()
            ->assertDontSee('"onmouseover="', false)
            ->assertDontSee('<script>', false)
            ->assertSee('&quot;onmouseover=&quot;alert(1)&lt;script&gt;', false);
    }

    #[Test]
    public function a_single_icon_keeps_the_background_circle(): void
    {
        Social::factory()->create(['is_active' => 1, 'icon' => 'instagram', 'link' => 'https://instagram.test']);

        $this->renderWidget()
            ->assertSeeInOrder(['fa-stack', 'fa-circle fa-stack-2x', 'fa-brands fa-instagram fa-stack-1x fa-inverse'], false)
            ->assertDontSee('fa-solid fa-instagram', false)
            ->assertDontSee('fab', false);
    }

    #[Test]
    public function a_double_icon_renders_as_two_stacked_icons(): void
    {
        Social::factory()->create(['is_active' => 1, 'icon' => 'square,facebook']);

        $this->renderWidget()
            ->assertSee('fa-solid fa-square fa-stack-2x', false)
            ->assertSee('fa-brands fa-facebook fa-stack-1x', false)
            ->assertDontSee('fa-square,facebook', false)
            ->assertDontSee('fa-circle', false);
    }

    private function renderWidget(): TestView
    {
        return $this->blade('<x-website.widgets.social />');
    }
}
