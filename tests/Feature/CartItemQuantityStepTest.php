<?php

namespace Tests\Feature;

use App\Models\CartItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CartHelper;
use Tests\Support\ProductHelper;
use Tests\Support\UserHelper;
use Tests\TestCase;

class CartItemQuantityStepTest extends TestCase
{
    use CartHelper, ProductHelper, UserHelper;
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutExceptionHandling();
        $this->withoutMiddleware();
    }

    #[Test]
    public function its_possible_to_update_cart_item_quantity()
    {
        $this->cart = $this->createCartWithCustomer(['code' => 'C0002']);
        $this->addProductToCart();
        $this->cart_item = $this->cart->cart_items->first();

        $data = ['id' => $this->cart_item->id, 'quantity' => 2, 'action' => 'increment'];
        $response = $this->post('/api/store/cart-item-update-stepper', $data);

        $response->assertJsonFragment(['quantity' => 5]);
    }

    #[Test]
    public function its_possible_delete_a_item_from_cart_when_quantity_is_zero()
    {
        $cart = $this->createCartWithCustomer(['code' => 'C0002']);
        $this->addProductToCart();
        $cart_item = $cart->cart_items->first();

        $data = ['id' => $cart_item->id, 'quantity' => 12, 'action' => 'decrement'];
        $response = $this->post('/api/store/cart-item-update-stepper', $data);

        $response->assertJson([
            'status' => 'OK',
        ]);
        $this->assertEquals(0, CartItem::count());
    }
}
