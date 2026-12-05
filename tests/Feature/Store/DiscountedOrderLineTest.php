<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Notifications\NewOrderNotification;
use App\Models\Address;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Constraints\SeeInOrder;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A placed order shows each Price Rule discounted line from the values recorded on it:
 * unit price, rule label, full total struck through, discounted total.
 */
class DiscountedOrderLineTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_order_notification_shows_a_tier_line_with_its_percentage_and_both_totals(): void
    {
        $order = $this->createOrder();
        $this->addLine($order, 'Tiered', price: 10, quantity: 5, reduction: 10, total: 40, label: '−20%');

        $html = (string) new NewOrderNotification($order)->toMail($order->user)->render();

        $this->assertThat(['Tiered', '€ 10,00', '−20%', '<s ', '€ 50,00', '</s>', '€ 40,00'], new SeeInOrder($html));
    }

    #[Test]
    public function the_order_notification_shows_a_three_for_two_line_with_its_recorded_label(): void
    {
        $order = $this->createOrder();
        $this->addLine($order, 'Bundled', price: 10, quantity: 4, reduction: 10, total: 30, label: '3x2');

        $html = (string) new NewOrderNotification($order)->toMail($order->user)->render();

        $this->assertThat(['Bundled', '€ 10,00', '3x2', '<s ', '€ 40,00', '</s>', '€ 30,00'], new SeeInOrder($html));
        $this->assertStringNotContainsString('%', strip_tags($html));
    }

    #[Test]
    public function an_undiscounted_line_shows_its_total_alone(): void
    {
        $order = $this->createOrder();
        $this->addLine($order, 'Plain', price: 20, quantity: 2, reduction: 0, total: 40);

        $html = (string) new NewOrderNotification($order)->toMail($order->user)->render();

        $this->assertThat(['Plain', '€ 20,00', '€ 40,00'], new SeeInOrder($html));
        $this->assertStringNotContainsString('<s ', $html);
    }

    #[Test]
    public function the_customer_order_page_shows_the_discounted_line(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        Article::factory()->create(['slug' => 'dashboard']);
        $order = $this->createOrder();
        $this->addLine($order, 'Tiered', price: 10, quantity: 5, reduction: 10, total: 40, label: '−20%');

        $this->actingAs($order->user)
            ->get(route('order.detail', $order))
            ->assertSeeInOrder(['Tiered', '€ 10,00', '−20%', '<s ', '€ 50,00', '</s>', '€ 40,00'], false);
    }

    #[Test]
    public function the_admin_order_page_shows_the_discounted_line(): void
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'it']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $order = $this->createOrder();
        $this->addLine($order, 'Tiered', price: 10, quantity: 5, reduction: 10, total: 40, label: '−20%');

        $this->actingAs($adminUser, 'admin')
            ->get(route('admin_view', ['section' => 'orders', 'id' => $order->id]))
            ->assertSeeInOrder(['Tiered', '€ 10,00', '−20%', '<s ', '€ 50,00', '</s>', '€ 40,00'], false);
    }

    private function createOrder(): Order
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->for(Country::factory())->create();

        $order = Order::factory()->for($user)->for(OrderStatus::factory(), 'status')->create([
            'cart_id' => Cart::factory()->for($user)->create()->id,
            'billing_address_id' => $address->id,
            'billing_formatted_address' => $address->street,
            'shipping_address_id' => $address->id,
            'shipping_formatted_address' => $address->street,
        ]);
        Payment::factory()->for($order)->create();

        return $order;
    }

    private function addLine(Order $order, string $description, float $price, int $quantity, float $reduction, float $total, ?string $label = null): void
    {
        OrderItem::create([
            'order_id' => $order->id,
            'cartitem_id' => 0,
            'product_description' => $description,
            'price' => $price,
            'quantity' => $quantity,
            'reduction_amount' => $reduction,
            'reduction_label' => $label,
            'final_price' => round($total / $quantity, 3),
            'total_price' => $total,
        ]);
    }
}
