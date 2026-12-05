<?php

namespace Tests\Unit;

use App\eraCms\Domain\Store\Wishlist\Action\AddItemToWishlist;
use App\eraCms\Domain\Store\Wishlist\Action\DeleteItemFromWishlistAction;
use App\eraCms\Domain\Store\Wishlist\Service\UserWishlistService;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ProductHelper;
use Tests\Support\WishlistHelper;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use ProductHelper;
    use RefreshDatabase;
    use WishlistHelper;

    protected function setUp(): void
    {
        parent::setUp();
    }

    #[Test]
    public function user_can_create_a_wish_list()
    {
        $user = User::factory()->create();
        UserWishlistService::createUserWishlist(user: $user);
        $this->assertDatabaseCount('wishlists', 1);
    }

    #[Test]
    public function user_must_have_only_an_active_wish_list()
    {
        $user = User::factory()->create();
        UserWishlistService::getUserWishlist($user);

        $this->assertEquals(1, $user->activeWishlist()->count());
    }

    #[Test]
    public function user_can_add_item_to_wishlist()
    {
        $user = User::factory()->create();

        $this->addProductWishlist($user);
        $this->addProductWishlist($user);
        $this->assertEquals(2, $user->activeWishlist()->items->count());
    }

    #[Test]
    public function product_variant_can_be_added_to_wishlist()
    {
        $product = $this->createProduct(['price' => 20]);

        $user = User::factory()->create();
        $product->variants()->create(['price' => 10]);
        $product_variant = $product->variants()->create(['price' => 15]);
        (new AddItemToWishlist($user))->execute(
            ['product_code' => $product->code,
                'quantity' => 2,
                'product_variant_id' => $product_variant->id,
            ]
        );
        (new AddItemToWishlist($user))->execute(
            ['product_code' => $product->code,
                'quantity' => 2,
                'product_variant_id' => $product_variant->id,
            ]
        );
        $this->assertDatabaseHas('Wishlist_items', ['product_variant_id' => $product_variant->id]);
        $this->assertDatabaseHas('Wishlist_items', ['quantity' => 2]);
    }

    #[Test]
    public function when_user_add_the_same_item_to_wishlist_the_quantity_must_be_the_last()
    {
        $user = User::factory()->create();
        $product = $this->createProduct(['price' => 20]);
        (new AddItemToWishlist($user))->execute(['product_code' => $product->code, 'quantity' => 2]);
        (new AddItemToWishlist($user))->execute(['product_code' => $product->code, 'quantity' => 3]);
        $wishlist = UserWishlistService::getUserWishlist($user);
        $this->assertCount(1, $user->activeWishlist()->items->where('product_code', $product->code));
        $quantity = WishlistItem::select('quantity')->where('product_code', $product->code)->where('wishlist_id', $wishlist->id)->first()->quantity;
        $this->assertEquals(3, $quantity);
    }

    #[Test]
    public function wishlist_item_can_be_deleted()
    {
        $user = User::factory()->create();
        $this->addProductWishlist($user);
        $user_2 = User::factory()->create();
        $wishlist_item_2 = $this->addProductWishlist($user_2);
        $wishlist_2 = UserWishlistService::getUserWishlist($user_2);
        $this->assertTrue((new DeleteItemFromWishlistAction($wishlist_2))->execute($wishlist_item_2->id));
    }
}
