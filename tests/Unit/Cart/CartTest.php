<?php

namespace Tests\Unit\Cart;

use App\eraCms\Domain\Store\Cart\Action\DisableUserAbandonmentCartAction;
use App\eraCms\Domain\Store\Cart\CartStatus;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Cart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\CartHelper;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class CartTest extends TestCase
{
    use CartHelper;
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('eraCms.store.vat.apply', false);
    }

    #[Test]
    public function its_possibile_create_cart()
    {
        $cart = StoreHelper::cartCreate();
        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => 0]);
    }

    #[Test]
    public function sent_carts_keep_their_integer_status_and_are_not_active(): void
    {
        $this->actingAs(User::factory()->create());
        $cart = StoreHelper::cartCreate();

        $cart->markAsSent();

        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => 1]);
        $this->assertFalse(StoreHelper::getSessionCart());
        $this->assertFalse(StoreHelper::getUserCart());
    }

    #[Test]
    public function disabled_carts_keep_their_integer_status_and_are_not_active(): void
    {
        $this->actingAs(User::factory()->create());
        $cart = StoreHelper::cartCreate();

        $cart->markAsDisabled();

        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => 2]);
        $this->assertFalse(StoreHelper::getSessionCart());
        $this->assertFalse(StoreHelper::getUserCart());
    }

    #[Test]
    #[TestWith([1])]
    #[TestWith([4])]
    public function disabling_abandoned_carts_only_changes_the_users_new_carts(int $count): void
    {
        $user = User::factory()->create();
        $newCarts = Cart::factory()->count($count)->create(['user_id' => $user->id, 'status' => CartStatus::New->value]);
        $sentCart = Cart::factory()->create(['user_id' => $user->id, 'status' => CartStatus::Sent->value]);
        $otherCart = Cart::factory()->create(['status' => CartStatus::New->value]);

        DB::enableQueryLog();
        $disabled = new DisableUserAbandonmentCartAction($user)->execute();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($count, $disabled);
        $this->assertLessThanOrEqual($count + 1, $queries);
        foreach ($newCarts as $newCart) {
            $this->assertDatabaseHas('carts', ['id' => $newCart->id, 'status' => 2]);
        }
        $this->assertDatabaseHas('carts', ['id' => $sentCart->id, 'status' => 1]);
        $this->assertDatabaseHas('carts', ['id' => $otherCart->id, 'status' => 0]);
    }

    #[Test]
    public function its_possible_add_product_carts()
    {
        $cart = StoreHelper::cartCreate();
        $this->addProductToCart();
        $this->assertEquals(60.0, $cart->quote()->products);
    }

    #[Test]
    public function cart_counter_counts_the_distinct_products_by_default(): void
    {
        config()->set('eraCms.store.product_counter', 'product');
        $this->addTwoProductsToCart();

        $this->assertSame(2, StoreHelper::getCartItemCount());
    }

    #[Test]
    public function cart_counter_sums_the_quantities_when_configured_to(): void
    {
        config()->set('eraCms.store.product_counter', 'quantity');
        $this->addTwoProductsToCart();

        $this->assertSame(16, StoreHelper::getCartItemCount());
    }

    private function addTwoProductsToCart(): void
    {
        StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $this->createProduct(['price' => 20])->id, 'quantity' => 2]);
        StoreHelper::cartItemAdd(['product_id' => $this->createProduct(['price' => 10])->id, 'quantity' => 14]);
    }

    #[Test]
    public function discount_is_added_when_user_add_coupon()
    {
        $cart = StoreHelper::cartCreate();
        $this->addProductToCart();

        $this->addProductVariantToCart();
        $this->createCoupon();
        $cart->addDiscount('TESTAMOUNT');
        $this->assertEquals(75.0, $cart->discountedProducts());
    }

    #[Test]
    public function its_not_possibile_have_product_total_less_than_0_when_cart_has_coupon()
    {
        $cart = StoreHelper::cartCreate();
        $this->addProductToCart();

        $this->addProductVariantToCart();
        $this->createCoupon(['amount' => 100]);
        $cart->addDiscount('TESTAMOUNT');
        $this->assertEquals(0, $cart->discountedProducts());
        $this->assertEquals(0, $cart->quote()->total);
    }

    #[Test]
    public function calculate_cart_total_with_shipping_fee()
    {
        $cart = StoreHelper::cartCreate();
        $this->addProductToCart();
        $this->addProductVariantToCart();

        $this->createCoupon();
        $cart->addDiscount('TESTAMOUNT');

        $shipping = $this->createShippingMethod(['free_shipping_from' => '100']);
        $cart->addShippingMethod($shipping->id);

        $this->assertEquals(85.5, $cart->quote()->total);
    }

    #[Test]
    public function calculate_cart_total_with_shipping_fee_for_min_amount()
    {
        $cart = StoreHelper::cartCreate();

        $this->addProductToCart();
        $this->addProductVariantToCart();
        $this->createCoupon();
        $cart->addDiscount('TESTAMOUNT');

        $shipping = $this->createShippingMethod(['free_shipping_from' => '10']);
        $cart->addShippingMethod($shipping->id);

        $this->assertEquals(75, $cart->quote()->total);
    }

    #[Test]
    public function calculate_cart_total_amount()
    {
        $cart = StoreHelper::cartCreate();

        $this->addProductToCart();
        $this->addProductVariantToCart();

        $this->createCoupon(['amount' => 10]);
        $cart->addDiscount('TESTAMOUNT');

        $shipping = $this->createShippingMethod(['free_shipping_from' => '100', 'fee' => 10.5]);
        $cart->addShippingMethod($shipping->id);

        $payment_method = $this->createPaymentMethod(['fee' => 20]);
        $cart->addPaymentMethod($payment_method->id);

        $this->assertEquals(85, $cart->quote()->products); // 85
        $this->assertEquals(10, $cart->quote()->discount); // - 10
        $this->assertEquals(20, $cart->quote()->paymentFee);    // + 20
        $this->assertEquals(10.5, $cart->quote()->shipping); // +10.5
        $this->assertEquals(105.5, $cart->quote()->total); // 105.5
    }
}
