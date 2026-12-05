<?php

namespace Tests\Feature\Admin;

use App\eraCms\Domain\Store\Notifications\NewOrderNotification;
use App\Models\Address;
use App\Models\AdminUser;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

/**
 * An operator finds the orders whose Order Notification never went out and resends it.
 */
class AdminOrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $this->adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
    }

    #[Test]
    #[TestWith(['', ['notified', 'unnotified']])]
    #[TestWith(['filled', ['notified']])]
    #[TestWith(['empty', ['unnotified']])]
    public function the_list_filters_orders_by_whether_they_were_notified(string $filter, array $expected): void
    {
        $orders = [
            'notified' => $this->createOrder(Carbon::parse('2026-09-30 14:05')),
            'unnotified' => $this->createOrder(null),
        ];

        $response = $this->actingAs($this->adminUser, 'admin')
            ->getJson(route('admin_list_data', ['section' => 'orders', 'notified_at' => $filter]))
            ->assertOk();

        $field = collect($response->json('data.search.fields'))->firstWhere('key', 'notified_at');
        $this->assertSame('Notification email', $field['placeholder']);
        $this->assertSame([['value' => 'filled', 'label' => 'Sent'], ['value' => 'empty', 'label' => 'Not sent']], $field['options']);
        $expectedIds = array_map(fn (string $name): string => (string) $orders[$name]->id, $expected);
        $this->assertEqualsCanonicalizing($expectedIds, array_column($response->json('data.rows'), 'id'));
    }

    #[Test]
    public function the_list_shows_when_each_order_was_notified_and_offers_the_resend(): void
    {
        $order = $this->createOrder(Carbon::parse('2026-09-30 14:05'));

        $row = $this->actingAs($this->adminUser, 'admin')
            ->getJson(route('admin_list_data', ['section' => 'orders']))
            ->assertOk()
            ->json('data.rows.0');

        $this->assertSame('30/09/2026 14:05', collect($row['cells'])->firstWhere('column', 'notified_at')['value']);
        $resend = collect($row['actions'])->firstWhere('key', 'resend-notification');
        $this->assertSame(route('admin_order_resend_notification', ['section' => 'orders', 'id' => $order->id]), $resend['url']);
    }

    #[Test]
    #[TestWith([null])]
    #[TestWith(['2026-09-01 08:00'])]
    public function resending_sends_the_full_notification_and_records_it(?string $notifiedAt): void
    {
        Notification::fake();
        $this->freezeSecond();
        $order = $this->createOrder($notifiedAt === null ? null : Carbon::parse($notifiedAt));

        $this->actingAs($this->adminUser, 'admin')
            ->postJson(route('admin_order_resend_notification', ['section' => 'orders', 'id' => $order->id]))
            ->assertOk()
            ->assertJsonPath('status', 'OK')
            ->assertJsonPath('data.notified_at', now()->format('d/m/Y H:i'));

        Notification::assertSentToTimes($order->user, NewOrderNotification::class, 1);
        Notification::assertSentTo($order->user, NewOrderNotification::class, fn (NewOrderNotification $notification): bool => $notification->notifyToAdmin);
        $this->assertEquals(now(), $order->fresh()->notified_at);
    }

    #[Test]
    public function a_failing_resend_is_reported_and_leaves_the_order_as_it_was(): void
    {
        Exceptions::fake();
        $this->mock(MailChannel::class)->shouldReceive('send')->andThrow(new RuntimeException('SMTP down'));
        $order = $this->createOrder(null);

        $this->actingAs($this->adminUser, 'admin')
            ->postJson(route('admin_order_resend_notification', ['section' => 'orders', 'id' => $order->id]))
            ->assertUnprocessable()
            ->assertJsonPath('status', 'KO');

        Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getMessage() === 'SMTP down');
        $this->assertNull($order->fresh()->notified_at);
    }

    #[Test]
    public function the_resend_is_refused_when_the_section_does_not_enable_it(): void
    {
        Notification::fake();
        config()->set('eraCms.admin.list.section.orders.actions.resend-notification', 0);
        $order = $this->createOrder(null);

        $this->actingAs($this->adminUser, 'admin')
            ->post(route('admin_order_resend_notification', ['section' => 'orders', 'id' => $order->id]))
            ->assertRedirect(admin_resolve_path());

        Notification::assertNothingSent();
        $this->assertNull($order->fresh()->notified_at);
    }

    #[Test]
    public function a_read_only_section_refuses_the_resend(): void
    {
        Notification::fake();
        config()->set('eraCms.admin.list.section.orders.read_only', true);
        $order = $this->createOrder(null);

        $this->actingAs($this->adminUser, 'admin')
            ->post(route('admin_order_resend_notification', ['section' => 'orders', 'id' => $order->id]))
            ->assertRedirect(admin_resolve_path());

        Notification::assertNothingSent();
        $this->assertNull($order->fresh()->notified_at);
    }

    #[Test]
    public function a_guest_cannot_resend(): void
    {
        Notification::fake();
        $order = $this->createOrder(null);

        $this->post(route('admin_order_resend_notification', ['section' => 'orders', 'id' => $order->id]))
            ->assertRedirect();

        Notification::assertNothingSent();
    }

    private function createOrder(?Carbon $notifiedAt): Order
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->for(Country::factory())->create();

        $order = Order::factory()->for($user)->create([
            'cart_id' => Cart::factory()->for($user)->create()->id,
            'billing_address_id' => $address->id,
            'shipping_address_id' => $address->id,
        ]);
        $order->forceFill(['notified_at' => $notifiedAt])->save();

        return $order;
    }
}
