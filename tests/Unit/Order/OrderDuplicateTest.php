<?php

namespace Tests\Unit\Order;

use App\eraCms\Domain\Store\Order\Action\CreateOrderAction;
use App\eraCms\Domain\Store\Order\Action\OrderDuplicateAction;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Address;
use App\Models\Country;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CartHelper;
use Tests\Support\ProductHelper;
use Tests\Support\UserHelper;
use Tests\TestCase;

class OrderDuplicateTest extends TestCase
{
    use CartHelper, ProductHelper,  UserHelper;
    use RefreshDatabase;
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
    }

    #[Test]
    public function cart_can_be_created_from_order()
    {
        $user = User::factory()->create();
        $this->addProductToCart();
        $this->addProductToCart();
        $this->createCartItemWithMeta();
        $country = Country::factory()->create();
        $address = Address::factory()->create(['country_id' => $country->id, 'user_id' => $user->id]);
        $cart = StoreHelper::getSessionCart();
        $cart->update(['shipping_address_id' => $address->id, 'user_id' => $user->id]);

        $order = (new CreateOrderAction($cart))->execute();
        (new OrderDuplicateAction(order: $order))->execute();
        $new_cart = StoreHelper::getSessionCart();
        $this->assertEquals($cart->cart_items()->count(), $new_cart->cart_items()->count());
    }

    #[Test]
    public function cart_created_from_order_not_contains_inactive_products()
    {
        $user = User::factory()->create();
        $this->addProductToCart();
        $this->addProductToCart();

        $product = $this->createProduct(['price' => 20]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);
        $product->update(['is_active' => 0]);

        $country = Country::factory()->create();
        $address = Address::factory()->create(['country_id' => $country->id, 'user_id' => $user->id]);
        $cart = StoreHelper::getSessionCart();
        $cart->update(['shipping_address_id' => $address->id, 'user_id' => $user->id]);

        $order = (new CreateOrderAction($cart))->execute();
        (new OrderDuplicateAction(order: $order))->execute();
        $new_cart = StoreHelper::getSessionCart();
        $this->assertEquals(2, $new_cart->cart_items()->count());
    }

    #[Test]
    public function cart_created_from_order_skips_products_without_code()
    {
        $user = User::factory()->create();
        $product = $this->createProduct(['price' => 20]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);
        $product->update(['code' => null]);

        $this->addProductToCart();
        $this->addProductToCart();

        $country = Country::factory()->create();
        $address = Address::factory()->create(['country_id' => $country->id, 'user_id' => $user->id]);
        $cart = StoreHelper::getSessionCart();
        $cart->update(['shipping_address_id' => $address->id, 'user_id' => $user->id]);

        $order = (new CreateOrderAction($cart))->execute();
        (new OrderDuplicateAction(order: $order))->execute();
        $new_cart = StoreHelper::getSessionCart();
        $this->assertEquals(2, $new_cart->cart_items()->count());
    }

    #[Test]
    public function cart_created_from_order_skips_variants_that_are_no_longer_orderable(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct(['price' => 20]);
        [$orderable, $inactive, $unavailable, $soldOut] = ProductVariant::factory()->for($product)->count(4)->create(['quantity' => 10]);
        foreach ([$orderable, $inactive, $unavailable, $soldOut] as $variant) {
            StoreHelper::cartItemAdd(['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 2]);
        }
        $address = Address::factory()->for($user)->create(['country_id' => Country::factory()->create()->id]);
        $cart = StoreHelper::getSessionCart();
        $cart->update(['shipping_address_id' => $address->id, 'user_id' => $user->id]);
        $order = (new CreateOrderAction($cart))->execute();
        $inactive->update(['is_active' => false]);
        $unavailable->update(['available_for_order' => false]);
        $soldOut->update(['quantity' => 0]);

        (new OrderDuplicateAction(order: $order))->execute();

        $line = StoreHelper::getSessionCart()->cart_items()->sole();
        $this->assertSame($orderable->id, $line->product_variant_id);
        $this->assertSame(2, $line->quantity);
        $this->assertContains($product->code.' - '.$product->title, session('error'));
    }

    #[Test]
    public function cart_created_from_order_skips_lines_whose_variant_moved_to_another_product()
    {
        $user = User::factory()->create();
        $this->addProductToCart();

        $product = $this->createProduct(['price' => 20]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'quantity' => 10]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 2]);
        $variant->update(['product_id' => $this->createProduct()->id]);

        $this->addProductToCart();

        $country = Country::factory()->create();
        $address = Address::factory()->create(['country_id' => $country->id, 'user_id' => $user->id]);
        $cart = StoreHelper::getSessionCart();
        $cart->update(['shipping_address_id' => $address->id, 'user_id' => $user->id]);

        $order = (new CreateOrderAction($cart))->execute();
        (new OrderDuplicateAction(order: $order))->execute();
        $new_cart = StoreHelper::getSessionCart();
        $this->assertEquals(2, $new_cart->cart_items()->count());
        $this->assertContains($product->code.' - '.$product->title, session('error'));
    }
}
