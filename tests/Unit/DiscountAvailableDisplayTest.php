<?php

namespace Tests\Unit;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Discount;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DiscountAvailableDisplayTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_limited_discount_displays_the_remaining_uses(): void
    {
        $discount = Discount::factory()->create(['uses' => 5]);
        $user = User::factory()->create();
        $cart = Cart::factory()->for($user)->create();
        $address = Address::factory()->for($user)->for(Country::factory())->create();
        Order::factory()->for($user)->create([
            'cart_id' => $cart->id,
            'billing_address_id' => $address->id,
            'shipping_address_id' => $address->id,
            'discount_code' => $discount->code,
        ]);

        $this->assertSame(4, $discount->available_display);
    }

    #[Test]
    public function an_unlimited_discount_displays_the_infinity_icon(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $discount = Discount::factory()->create(['uses' => null]);

        $this->assertInstanceOf(HtmlString::class, $discount->available_display);
        $this->assertStringContainsString('fa-infinity', $discount->available_display->toHtml());
    }

    #[Test]
    public function a_new_discount_without_uses_displays_the_infinity_icon_without_warnings(): void
    {
        config(['eraCms.website.option.icons' => 'fa']);

        $discount = new Discount;

        $this->assertInstanceOf(HtmlString::class, $discount->available_display);
        $this->assertStringContainsString('fa-infinity', $discount->available_display->toHtml());
    }
}
