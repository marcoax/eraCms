<?php

namespace Tests\Feature\Website;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

class LocalizedPagesTest extends TestCase
{
    use RefreshDatabase;
    use SettingsHelper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->flushSettingsCache();
    }

    protected function tearDown(): void
    {
        $this->flushSettingsCache();

        parent::tearDown();
    }

    #[Test]
    public function the_localized_faq_url_renders_the_faq_page(): void
    {
        $this->refreshApplicationForWebsiteUri('/en/faq');
        Article::factory()->create(['slug' => 'faq', 'title' => 'Frequently asked questions']);

        $this->get('/en/faq')
            ->assertOk()
            ->assertViewIs('website.faq.index')
            ->assertSee('Frequently asked questions');
    }

    #[Test]
    #[DataProvider('courseLocales')]
    public function translated_urls_render_in_the_requested_language(string $locale, string $slug, string $title): void
    {
        $uri = '/'.$locale.'/'.$slug;
        $this->refreshApplicationForWebsiteUri($uri);
        Article::factory()->create(['slug' => $slug, 'title' => $title]);

        $this->get($uri)
            ->assertOk()
            ->assertViewIs('website.courses.index')
            ->assertSee('<html lang="'.$locale.'">', false)
            ->assertSee($title);

        $this->assertSame($locale, app()->getLocale());
    }

    /** @return array<string, array{string, string, string}> */
    public static function courseLocales(): array
    {
        return [
            'English' => ['en', 'courses', 'English courses'],
            'Italian' => ['it', 'corsi', 'Corsi italiani'],
        ];
    }

    #[Test]
    public function an_unprefixed_url_redirects_to_the_same_page_and_preserves_the_query(): void
    {
        $this->refreshApplicationForWebsiteUri('/faq?source=triage');

        $this->get('/faq?source=triage')->assertRedirect('/en/faq?source=triage');

        $this->refreshApplicationForWebsiteUri('/en/faq?source=triage');
        Article::factory()->create(['slug' => 'faq']);

        $this->get('/en/faq?source=triage')->assertOk()->assertViewIs('website.faq.index');
    }

    #[Test]
    #[DataProvider('bannerLocales')]
    public function the_layout_includes_the_banner_for_the_current_policy(string $locale): void
    {
        $uri = '/'.$locale.'/faq';
        $this->refreshApplicationForWebsiteUri($uri);
        Article::factory()->create(['slug' => 'faq']);
        $this->createSetting('iubenda_site', '123456');
        $this->createSetting('iubenda_code_'.$locale, '654321');

        $this->get($uri)
            ->assertOk()
            ->assertSee('_iub.csConfiguration', false)
            ->assertSee('cdn.iubenda.com/cs/iubenda_cs.js', false)
            ->assertSee('cookiePolicyId: 654321', false)
            ->assertSee('lang: "'.$locale.'"', false);
    }

    /** @return array<string, array{string}> */
    public static function bannerLocales(): array
    {
        return [
            'English' => ['en'],
            'Italian' => ['it'],
        ];
    }

    #[Test]
    public function the_layout_omits_the_banner_without_a_site_id(): void
    {
        $this->refreshApplicationForWebsiteUri('/en/faq');
        Article::factory()->create(['slug' => 'faq']);
        $this->createSetting('iubenda_code_en', '654321');

        $this->get('/en/faq')
            ->assertOk()
            ->assertDontSee('_iub.csConfiguration', false)
            ->assertDontSee('cdn.iubenda.com/cs/iubenda_cs.js', false);
    }

    #[Test]
    public function the_layout_omits_the_banner_when_only_another_language_has_a_policy(): void
    {
        $this->refreshApplicationForWebsiteUri('/it/faq');
        Article::factory()->create(['slug' => 'faq']);
        $this->createSetting('iubenda_site', '123456');
        $this->createSetting('iubenda_code_en', '654321');

        $this->get('/it/faq')
            ->assertOk()
            ->assertDontSee('_iub.csConfiguration', false)
            ->assertDontSee('cdn.iubenda.com/cs/iubenda_cs.js', false);
    }
}
