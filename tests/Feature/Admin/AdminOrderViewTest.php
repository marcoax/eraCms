<?php

namespace Tests\Feature\Admin;

use App\Models\Address;
use App\Models\AdminUser;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminOrderViewTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = AdminUser::factory()->create(['locale' => 'it']);
        $role = Role::factory()->create(['name' => 'admin', 'level' => 10]);
        $this->adminUser->roles()->attach($role);
    }

    #[Test]
    public function it_renders_an_existing_order(): void
    {
        $status = OrderStatus::factory()->make();
        $status->setRawAttributes([
            ...$status->getAttributes(),
            'description' => fake()->sentence(),
        ]);
        $status->save();
        $user = User::factory()->create();
        $cart = Cart::factory()->for($user)->create();
        $country = Country::factory()->create();
        $address = Address::factory()->create([
            'country_id' => $country->id,
            'user_id' => $user->id,
        ]);
        $order = Order::factory()->for($user)->for($status, 'status')->create([
            'cart_id' => $cart->id,
            'billing_address_id' => $address->getKey(),
            'billing_formatted_address' => $address->getAttribute('street'),
            'shipping_address_id' => $address->getKey(),
            'shipping_formatted_address' => $address->getAttribute('street'),
        ]);
        Payment::factory()->for($order)->create();

        $this->actingAs($this->adminUser, 'admin')
            ->get(route('admin_view', [
                'section' => 'orders',
                'id' => $order->id,
            ]))
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee('<admin-edit-tabs>', false)
            ->assertSee('<tabs-trigger value="content_tab">', false)
            ->assertSee('<tabs-content value="content_tab" force-mount>', false);
    }

    #[Test]
    public function it_returns_not_found_for_a_missing_order(): void
    {
        $this->actingAs($this->adminUser, 'admin')
            ->get(route('admin_view', [
                'section' => 'orders',
                'id' => 999999,
            ]))
            ->assertNotFound();
    }
}
