<?php

namespace Tests\Feature;

use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\Discount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class ApiCouponTest extends TestCase
{
    use ProductHelper;
    use RefreshDatabase;
    use WithoutMiddleware;

    #[Test]
    public function user_can_add_a_valid_coupon()
    {
        $cart = StoreHelper::cartCreate();
        $this->createCoupon();
        $response = $this->json('GET', '/api/store/validate-coupon?code=TESTAMOUNT', ['Accept' => 'application/json']);
        $response->assertJson(['status' => 'OK']);
        $cart->addDiscount('TESTAMOUNT');
        $response->assertStatus(200);
        $this->assertEquals('TESTAMOUNT', $cart->discount_code);
    }

    #[Test]
    public function user_can_not_add_a_invalid_coupon()
    {
        StoreHelper::cartCreate();
        $this->createCoupon();

        $response = $this->json('GET', '/api/store/validate-coupon?code=TESTAMOUNT1', ['Accept' => 'application/json']);
        $response->assertStatus(422);
        $response->assertJson(['message' => 'The selected code is invalid.']);
    }

    #[Test]
    public function user_cant_add_an_expired_coupon()
    {
        StoreHelper::cartCreate();
        $this->createCoupon(['date_end' => '2021-10-10']);
        $response = $this->json('GET', '/api/store/validate-coupon?code=TESTAMOUNT', ['Accept' => 'application/json']);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $response->assertJson(['status' => 'KO']);
    }

    #[Test]
    public function its_possibile_delete_coupon_from_cart()
    {
        $cart = StoreHelper::cartCreate();
        $cart->addDiscount('TESTAMOUNT');
        $response = $this->json('delete', '/api/store/coupon-remove', ['Accept' => 'application/json']);
        $response->assertStatus(Response::HTTP_OK);
        $this->assertDatabaseMissing('carts', [
            'discount_code' => 'TESTAMOUNT',
        ]);
    }

    #[Test]
    public function removing_the_coupon_returns_the_updated_cart_quote()
    {
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $this->createProduct(['price' => 20])->id, 'quantity' => 2]);
        $this->createCoupon();
        $cart->addDiscount('TESTAMOUNT');

        $response = $this->json('delete', '/api/store/coupon-remove');

        $response->assertOk()
            ->assertJsonPath('data.cart.discount_code', null)
            ->assertJsonPath('data.cart.quote.discount', 0)
            ->assertJsonPath('data.cart.quote.total', 40);
    }

    #[Test]
    public function removing_an_expired_coupon_returns_a_cart_without_its_label_or_discount(): void
    {
        $this->freezeTime();
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $this->createProduct(['price' => 20])->id, 'quantity' => 2]);
        $discount = Discount::factory()->create(['date_end' => today()->subDay()]);
        $cart->addDiscount($discount->code);

        $response = $this->deleteJson(route('store.coupon.remove'));

        $response->assertOk()
            ->assertJsonPath('status', 'OK')
            ->assertJsonPath('data.cart.discount_code', null)
            ->assertJsonPath('data.cart.discount_label', null)
            ->assertJsonPath('data.cart.discount_is_valid', null)
            ->assertJsonPath('data.cart.quote.discount', 0)
            ->assertJsonPath('data.cart.quote.total', 40);
        $this->assertNull($cart->fresh()->discount_code);
    }
}
