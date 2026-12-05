<?php

namespace Tests\Feature\Website;

use App\eraCms\Domain\Website\NavigationMenuType;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Widget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;
use ValueError;

/**
 * The `capability:{name}` middleware on the website routes, and the parts of
 * the pages that disappear with their Capability.
 */
class CapabilityGatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
    }

    #[Test]
    public function a_misspelt_capability_on_a_route_throws_instead_of_reading_as_off(): void
    {
        Route::post('/capability-typo', fn () => 'reached')->middleware('capability:newsleter');

        $this->withoutExceptionHandling();
        $this->expectException(ValueError::class);

        $this->post('/capability-typo');
    }

    #[Test]
    public function the_newsletter_subscription_answers_404_in_json_when_the_newsletter_is_off(): void
    {
        config(['eraCms.capabilities.newsletter' => false]);

        $response = $this->postJson('api/newsletter', ['email' => 'marco@test.it', 'privacy' => 1]);

        $response->assertNotFound();
        $response->assertHeader('Content-Type', 'application/json');
        $this->assertDatabaseCount('newsletters', 0);
    }

    #[Test]
    public function the_footer_has_no_newsletter_widget_when_the_newsletter_is_off(): void
    {
        $this->createContactsPage();
        config(['eraCms.capabilities.newsletter' => false]);

        $response = $this->get('/contacts');

        $response->assertOk();
        $response->assertSee('Write to us');
        $response->assertDontSee('<the-newsletter', false);
    }

    #[Test]
    public function the_footer_shows_the_newsletter_widget_when_enabled(): void
    {
        config(['eraCms.capabilities.newsletter' => true]);
        $this->createContactsPage();

        $this->get('/contacts')->assertSee('<the-newsletter', false);
    }

    #[Test]
    public function the_contact_form_submission_redirects_home_when_the_contact_form_is_off(): void
    {
        config(['eraCms.capabilities.contact-form' => false]);

        $response = $this->post('/contacts/', []);

        $response->assertRedirect('/');
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('contacts', 0);
    }

    #[Test]
    public function the_contacts_page_shows_the_page_text_instead_of_the_form_when_the_contact_form_is_off(): void
    {
        $this->createContactsPage();
        config(['eraCms.capabilities.contact-form' => false]);

        $response = $this->get('/contacts');

        $response->assertOk();
        $response->assertSee('Write to us');
        $response->assertSee('<p>Call us during office hours.</p>', false);
        $response->assertDontSee('name="surname"', false);
    }

    #[Test]
    public function the_contacts_page_without_its_article_still_shows_the_address_when_the_contact_form_is_off(): void
    {
        config([
            'eraCms.capabilities.contact-form' => false,
            'eraCms.website.option.app.address' => 'Via Roma 1',
        ]);

        $response = $this->get('/contacts');

        $response->assertOk();
        $response->assertSee('Via Roma 1');
        $response->assertSee('<div id="map"></div>', false);
    }

    #[Test]
    public function the_contacts_page_hides_an_inactive_article_when_the_contact_form_is_off(): void
    {
        $this->createContactsPage(isActive: false);
        config([
            'eraCms.capabilities.contact-form' => false,
            'eraCms.website.option.app.address' => 'Via Roma 1',
        ]);

        $response = $this->get('/contacts');

        $response->assertOk();
        $response->assertSee('Via Roma 1');
        $response->assertDontSee('Write to us');
        $response->assertDontSee('Call us during office hours.');
    }

    #[Test]
    public function the_contacts_page_shows_the_form_when_enabled(): void
    {
        config(['eraCms.capabilities.contact-form' => true]);
        $this->createContactsPage();

        $response = $this->get('/contacts');

        $response->assertSee('name="surname"', false);
        $response->assertDontSee('<p>Call us during office hours.</p>', false);
    }

    #[Test]
    #[TestWith(['/users/login'])]
    #[TestWith(['/register'])]
    #[TestWith(['/password/reset'])]
    #[TestWith(['/users/dashboard'])]
    #[TestWith(['/users/profile'])]
    #[TestWith(['/social_auth/google'])]
    public function a_reserved_area_page_redirects_home_when_the_reserved_area_is_off(string $uri): void
    {
        config(['eraCms.capabilities.reserved-area' => false]);

        $this->get($uri)->assertRedirect('/');
    }

    #[Test]
    public function logout_still_works_when_the_reserved_area_is_off(): void
    {
        config(['eraCms.capabilities.reserved-area' => false]);

        $this->actingAs(User::factory()->create())->post('/logout');

        $this->assertGuest();
    }

    #[Test]
    #[TestWith([true])]
    #[TestWith([false])]
    public function the_reserved_area_only_offers_orders_when_the_store_is_on(bool $storeEnabled): void
    {
        $this->setStoreStatus($storeEnabled);
        $user = User::factory()->create(['firstname' => 'Morgan']);
        Article::factory()->create(['slug' => 'profile']);

        $profile = $this->actingAs($user)->get('/users/profile')
            ->assertOk()->assertSeeText('Personal details')->assertSeeText('Sign out')
            ->assertDontSee('role="status"', false)
            ->assertDontSee('role="alert"', false);

        if ($storeEnabled) {
            $profile->assertSeeText('Orders');
        } else {
            $profile->assertDontSeeText('Orders');
        }
    }

    #[Test]
    public function the_dashboard_lists_the_orders_when_the_store_is_on(): void
    {
        $this->setStoreStatus(true);
        Article::factory()->create(['slug' => 'dashboard']);

        $this->actingAs(User::factory()->create(['firstname' => 'Morgan']))->get('/users/dashboard')
            ->assertOk()->assertSeeText('Hi, Morgan')->assertSeeText('Sign out')
            ->assertSee('<order-list', false);
    }

    #[Test]
    public function the_dashboard_redirects_to_the_profile_when_the_store_is_off(): void
    {
        $this->setStoreStatus(false);

        $this->actingAs(User::factory()->create())->get('/users/dashboard')
            ->assertRedirect(url_locale(route('user.profile')));
    }

    #[Test]
    public function the_cart_redirects_home_when_the_store_is_off(): void
    {
        $this->setStoreStatus(false);

        $this->get('/cart')->assertRedirect('/');
    }

    #[Test]
    #[TestWith(['reserved-area', false])]
    #[TestWith(['store', false])]
    public function the_product_page_offers_no_purchase_when_the_store_is_effectively_off(string $capability, bool $value): void
    {
        config(["eraCms.capabilities.{$capability}" => $value]);

        $response = $this->get($this->productPageUri());

        $response->assertOk();
        $response->assertSee(':store-enabled="false"', false);
    }

    #[Test]
    public function the_product_page_offers_the_purchase_when_the_store_is_enabled(): void
    {
        config([
            'eraCms.capabilities.store' => true,
            'eraCms.capabilities.reserved-area' => true,
        ]);
        $this->get($this->productPageUri())->assertSee(':store-enabled="true"', false);
    }

    #[Test]
    #[DataProvider('menuTypes')]
    public function the_navbar_has_no_cart_when_the_store_is_off(NavigationMenuType $type): void
    {
        config(['eraCms.capabilities.store' => false]);

        $html = $this->renderNavbar($type);

        $this->assertStringNotContainsString('<shopping-cart', $html);
        $this->assertDoesNotMatchRegularExpression('#href="[^"]*/cart"#', $html);
    }

    #[Test]
    #[DataProvider('menuTypes')]
    public function the_navbar_shows_the_cart_when_the_store_is_enabled(NavigationMenuType $type): void
    {
        config([
            'eraCms.capabilities.store' => true,
            'eraCms.capabilities.reserved-area' => true,
        ]);

        $this->assertStringContainsString('<shopping-cart', $this->renderNavbar($type));
    }

    #[Test]
    #[DataProvider('menuTypes')]
    public function the_navbar_has_no_login_when_the_reserved_area_is_off(NavigationMenuType $type): void
    {
        config(['eraCms.capabilities.reserved-area' => false]);

        $this->assertStringNotContainsString('users/login', $this->renderNavbar($type));
    }

    #[Test]
    #[DataProvider('menuTypes')]
    public function the_navbar_offers_the_login_when_the_reserved_area_is_on(NavigationMenuType $type): void
    {
        config(['eraCms.capabilities.reserved-area' => true]);

        $this->assertStringContainsString('users/login', $this->renderNavbar($type));
    }

    /**
     * @return array<string, array{NavigationMenuType}>
     */
    public static function menuTypes(): array
    {
        return array_combine(
            array_column(NavigationMenuType::cases(), 'value'),
            array_map(fn (NavigationMenuType $type): array => [$type], NavigationMenuType::cases())
        );
    }

    private function renderNavbar(NavigationMenuType $type): string
    {
        Cache::store('file')->flush();
        Setting::create(['domain' => 'website', 'key' => 'MENU_TYPE', 'value' => $type->value]);
        Cache::store('file')->flush();

        return (string) $this->blade('<x-website.partials.navbar :article="$article" />', ['article' => null]);
    }

    private function productPageUri(): string
    {
        Cache::store('file')->flush();
        Widget::factory()->create(['code' => 'shop-banner', 'is_active' => false]);
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        return "/products/{$category->slug}/{$product->slug}";
    }

    private function createContactsPage(bool $isActive = true): void
    {
        $article = Article::factory()->create(['is_active' => $isActive]);
        $article->translateOrNew('en')->title = 'Write to us';
        $article->translateOrNew('en')->slug = 'contacts';
        $article->translateOrNew('en')->description = '<p>Call us during office hours.</p>';
        $article->save();
    }
}
