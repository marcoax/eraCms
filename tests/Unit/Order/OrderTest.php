<?php

namespace Tests\Unit\Order;

use App\eraCms\Domain\Store\Order\Action\CreateOrderAction;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Address;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CartHelper;
use Tests\Support\ProductHelper;
use Tests\Support\UserHelper;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use CartHelper, ProductHelper,  UserHelper;
    use RefreshDatabase;
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
    }

    #[Test]
    public function create_order_from_cart()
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

        $this->assertEquals($cart->cart_items()->count(), $order->order_items()->count());
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => 1]);
    }

    #[Test]
    public function create_order_from_cart_with_notes()
    {
        $user = User::factory()->create();
        $this->addProductToCart();
        $this->addProductToCart();
        $this->createCartItemWithMeta();
        $country = Country::factory()->create();
        $address = Address::factory()->create(['country_id' => $country->id, 'user_id' => $user->id]);
        $cart = StoreHelper::getSessionCart();
        $cart->update(['shipping_address_id' => $address->id, 'user_id' => $user->id]);
        $cart->update(['notes' => 'my notes']);
        $order = (new CreateOrderAction($cart))->execute();
        $this->assertSame('my notes', $order->notes);
    }

    #[Test]
    public function create_order_from_cart_with_shipping_notes()
    {
        $user = User::factory()->create();
        $this->addProductToCart();
        $this->addProductToCart();
        $this->createCartItemWithMeta();
        $country = Country::factory()->create();
        $address = Address::factory()->create(['country_id' => $country->id, 'user_id' => $user->id]);
        $cart = StoreHelper::getSessionCart();
        $cart->update(['shipping_address_id' => $address->id, 'user_id' => $user->id]);
        $cart->update(['shipping_notes' => 'my notes']);
        $order = (new CreateOrderAction($cart))->execute();
        $this->assertSame('my notes', $order->shipping_notes);
    }

    #[Test]
    public function create_order_from_cart_stores_the_item_prices(): void
    {
        $user = User::factory()->create();
        $this->addProductToCart();
        $address = Address::factory()->create(['country_id' => Country::factory()->create()->id, 'user_id' => $user->id]);
        $cart = StoreHelper::getSessionCart();
        $cart->update(['shipping_address_id' => $address->id, 'user_id' => $user->id]);

        $order = (new CreateOrderAction($cart))->execute();

        $orderItem = $order->order_items()->sole();
        $this->assertSame(3, (int) $orderItem->quantity);
        $this->assertEquals(20, $orderItem->price);
        $this->assertEquals(0, $orderItem->reduction_amount);
        $this->assertEquals(20, $orderItem->final_price);
        $this->assertEquals(60, $orderItem->total_price);
    }
}
