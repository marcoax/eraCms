<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Wishlist\Action\AddItemToWishlist;
use App\eraCms\Domain\Store\Wishlist\Resources\WishlistItemsResource;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class WishlistControllerTest extends TestCase
{
    use ProductHelper;
    use RefreshDatabase;

    #[Test]
    public function an_authenticated_user_can_add_an_item_to_the_wishlist(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct(['price' => 20]);

        $this->actingAs($user)
            ->postJson(route('store.wishlistadd_item'), [
                'product_code' => $product->getAttribute('code'),
                'quantity' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'OK');

        $this->assertDatabaseHas('wishlist_items', [
            'product_code' => $product->getAttribute('code'),
            'quantity' => 2,
        ]);
    }

    #[Test]
    public function an_entry_without_a_variant_of_a_product_with_variants_links_to_variant_choice(): void
    {
        $product = $this->createProduct();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $plain = $this->createProduct();
        $action = new AddItemToWishlist(User::factory()->create());

        $withoutVariant = $action->execute(['product_code' => $product->code]);
        $withVariant = $action->execute(['product_code' => $product->code, 'product_variant_id' => $variant->id]);
        $withoutVariants = $action->execute(['product_code' => $plain->code]);

        $this->assertSame($product->getPermalink(), new WishlistItemsResource($withoutVariant)->resolve()['variant_choice_url']);
        $this->assertNull(new WishlistItemsResource($withVariant)->resolve()['variant_choice_url']);
        $this->assertNull(new WishlistItemsResource($withoutVariants)->resolve()['variant_choice_url']);
    }
}
