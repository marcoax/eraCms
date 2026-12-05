<?php

namespace Tests\Feature\Website;

use App\Models\Article;
use App\Models\Domain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SystemPageLocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
    }

    #[Test]
    public function the_login_page_uses_the_article_from_the_current_locale(): void
    {
        $englishArticle = Article::factory()->create();
        $englishArticle->translateOrNew('en')->title = 'English login';
        $englishArticle->translateOrNew('en')->slug = 'login';
        $englishArticle->save();

        $italianArticle = Article::factory()->create();
        $italianArticle->translateOrNew('it')->title = 'Accesso italiano';
        $italianArticle->translateOrNew('it')->slug = 'login';
        $italianArticle->save();

        $this->app->setLocale('it');

        $this->get('/users/login')
            ->assertOk()
            ->assertViewHas('article', fn (Article $article): bool => $article->is($italianArticle))
            ->assertSeeInOrder(['<h1 id="auth-page-title"', 'Accesso italiano', '</h1>'], false);
    }

    #[Test]
    #[DataProvider('systemPages')]
    public function system_pages_render_with_their_article(string $uri, string $slug, bool $requiresAuthentication): void
    {
        $article = Article::factory()->create(['slug' => $slug]);

        if ($requiresAuthentication) {
            $this->actingAs(User::factory()->create());
        }

        $this->get($uri)
            ->assertOk()
            ->assertViewHas('article', fn (Article $viewArticle): bool => $viewArticle->is($article));
    }

    #[Test]
    #[DataProvider('articleTemplates')]
    public function cms_articles_render_with_their_restyled_template(string $template, string $expectedText): void
    {
        $domain = Domain::factory()->create(['value' => $template]);
        Article::factory()->create([
            'slug' => 'preview-page',
            'title' => 'Preview page',
            'description' => 'Request preview text',
            'template_id' => $domain->id,
        ]);

        $this->get('/preview-page')
            ->assertViewIs('website.'.$template)
            ->assertSee($expectedText);
    }

    public static function articleTemplates(): array
    {
        return [
            'coming soon' => ['coming_soon', 'Coming soon'],
            'request' => ['users.request', 'Request preview text'],
        ];
    }

    public static function systemPages(): array
    {
        return [
            'login' => ['/users/login', 'login', false],
            'registration' => ['/register', 'register', false],
            'forgot password' => ['/password/reset', 'login', false],
            'reset password' => ['/password/reset/token?email=user@example.com', 'login', false],
            'dashboard' => ['/users/dashboard', 'dashboard', true],
            'profile' => ['/users/profile', 'profile', true],
            'search' => ['/search', 'search', false],
            'wishlist' => ['/users/wishlist', 'wishlist', true],
        ];
    }
}
