<?php

namespace Tests\Feature\Store;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WishlistPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
    }

    #[Test]
    public function the_wishlist_endpoint_returns_unauthorized_to_a_guest(): void
    {
        $product = Product::factory()->create(['code' => 'WISH-1']);

        $this->postJson('/api/wishlist/add_item', ['product_code' => $product->code, 'quantity' => 1])
            ->assertUnauthorized();

        $this->assertDatabaseCount('wishlist_items', 0);
    }

    #[Test]
    public function the_item_saved_from_the_product_page_appears_in_the_customers_wishlist(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['code' => 'WISH-1']);

        $this->actingAs($user)
            ->postJson('/api/wishlist/add_item', ['product_code' => $product->code, 'quantity' => 1])
            ->assertOk();

        $this->get('/users/wishlist')
            ->assertSeeInOrder(['aria-current="page"', 'Wishlist'], false)
            ->assertSee('WISH-1');
    }

    #[Test]
    public function the_wishlist_keeps_the_saved_code_when_the_product_is_gone(): void
    {
        $user = User::factory()->create();
        $wishlist = Wishlist::factory()->for($user)->create(['title' => 'My wishlist']);
        WishlistItem::factory()->create(['wishlist_id' => $wishlist->id, 'product_code' => 'REMOVED-PRODUCT']);

        $this->actingAs($user)->get('/users/wishlist')
            ->assertOk()
            ->assertSee('REMOVED-PRODUCT');
    }

    #[Test]
    public function the_empty_wishlist_links_back_to_the_shop_with_a_translated_label(): void
    {
        $this->actingAs(User::factory()->create())->get('/users/wishlist')
            ->assertOk()
            ->assertSee('shop-label="Back to the shop"', false);
    }
}
