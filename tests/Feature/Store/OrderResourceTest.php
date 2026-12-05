<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Order\Resources\OrderResource;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderResourceTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_lists_the_ordered_products_as_raw_lines(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->create(['user_id' => $user->id, 'country_id' => Country::factory()->create()->id]);
        $order = Order::factory()->for($user)->create([
            'cart_id' => Cart::factory()->for($user)->create()->id,
            'billing_address_id' => $address->id,
            'shipping_address_id' => $address->id,
        ]);
        Payment::factory()->for($order)->create();
        $order->order_items()->createMany([
            ['cartitem_id' => 1, 'product_description' => 'Red chair', 'quantity' => 2, 'price' => 10, 'total_price' => 20],
            ['cartitem_id' => 2, 'product_description' => '<b>Blue</b> table', 'quantity' => 1, 'price' => 50, 'total_price' => 50],
        ]);

        $payload = (new OrderResource($order))->resolve();

        $this->assertSame(['2x Red chair', '1x <b>Blue</b> table'], $payload['products_display']);
    }
}
