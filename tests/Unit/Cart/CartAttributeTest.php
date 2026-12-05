<?php

namespace Tests\Unit\Cart;

use App\Models\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CartHelper;
use Tests\Support\ProductHelper;
use Tests\Support\UserHelper;
use Tests\TestCase;

class CartAttributeTest extends TestCase
{
    use CartHelper, UserHelper;
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('eraCms.store.vat.apply', false);
    }

    #[Test]
    public function user_can_add_add_payment_and_shipment()
    {
        $cart = $this->createCartWithCustomer();

        $cart->add_payment_and_shipment(['shipping_notes' => 'shipping notes', 'shipping_method_id' => 1]);

        $this->assertDatabaseHas((new Cart)->getTable(), ['shipping_notes' => 'shipping notes', 'shipping_method_id' => 1]);
    }
}
