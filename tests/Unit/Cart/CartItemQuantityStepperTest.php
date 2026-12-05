<?php

namespace Tests\Unit\Cart;

use App\eraCms\Domain\Store\Cart\Action\CartItemUpdateQuantityAction;
use App\Models\CartItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CartHelper;
use Tests\Support\ProductHelper;
use Tests\Support\UserHelper;
use Tests\TestCase;

class CartItemQuantityStepperTest extends TestCase
{
    use CartHelper, ProductHelper,UserHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createUserAndLog();
    }

    #[Test]
    public function its_possible_increase_a_cart_item_quantity()
    {
        $cart = $this->createCartWithCustomer(['price_list_code' => '2000', 'type' => 'C']);
        $this->addProductToCart();
        $cart_item = $cart->cart_items->first();

        (new CartItemUpdateQuantityAction($cart))->execute(cart_item_id: $cart_item->id, quantity: 10);

        $this->assertEquals(13, $cart_item->quantity);
    }

    #[Test]
    public function its_possible_decrease_a_cart_item_quantity()
    {
        $cart = $this->createCartWithCustomer(['price_list_code' => '2000', 'type' => 'C']);
        $this->addProductToCart();
        $cart_item = $cart->cart_items->first();

        (new CartItemUpdateQuantityAction($cart))->execute(cart_item_id: $cart_item->id, quantity: 1, action: 'decrement');

        $this->assertEquals(2, $cart_item->quantity);
    }

    #[Test]
    public function if_quantity_is_zero_cart_item_must_be_deleted()
    {
        $cart = $this->createCartWithCustomer(['price_list_code' => '2000', 'type' => 'C']);
        $this->addProductToCart();
        $cart_item = $cart->cart_items->first();

        $this->addProductToCart();
        $this->addProductToCart();

        (new CartItemUpdateQuantityAction($cart))->execute(cart_item_id: $cart_item->id, quantity: 3, action: 'decrement');
        $this->assertEquals(2, CartItem::count());
    }
}
