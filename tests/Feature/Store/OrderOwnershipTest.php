<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Payment\BankTransfer;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Address;
use App\Models\Country;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CartHelper;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class OrderOwnershipTest extends TestCase
{
    use CartHelper;
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.store.min_order_amount' => 0]);
        $this->setStoreStatus();
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
    }

    #[Test]
    public function the_owner_sees_the_confirmation_page_of_their_order(): void
    {
        $order = $this->placedOrder();

        $this->get(route('store.order.confirm.success', $order->token))
            ->assertOk()
            ->assertSee('href="'.route('order.detail', $order->token).'"', false);
    }

    #[Test]
    public function another_customer_is_sent_home_from_the_confirmation_page(): void
    {
        $order = $this->placedOrder();
        $this->actingAs(User::factory()->create());

        $this->get(route('store.order.confirm.success', $order->token))->assertRedirect('/');
    }

    #[Test]
    public function the_owner_sees_the_detail_page_of_their_order(): void
    {
        $order = $this->placedOrder();

        $this->get(route('order.detail', $order->token))->assertOk();
    }

    #[Test]
    public function another_customer_cannot_see_the_detail_page_of_the_order(): void
    {
        $order = $this->placedOrder();
        $this->actingAs(User::factory()->create());

        $this->get(route('order.detail', $order->token))->assertNotFound();
    }

    #[Test]
    public function the_owner_can_duplicate_their_order_into_the_cart(): void
    {
        $order = $this->placedOrder();

        $this->get(route('store.order.duplicate', $order->token))->assertOk()->assertJsonPath('status', 'OK');

        $this->assertSame(2, StoreHelper::getSessionCart()->cart_items()->count());
    }

    #[Test]
    public function another_customer_cannot_duplicate_the_order_into_their_cart(): void
    {
        $order = $this->placedOrder();
        $this->actingAs(User::factory()->create());
        $this->createCartItemWithOutMeta();

        $this->get(route('store.order.duplicate', $order->token))->assertUnprocessable()->assertJsonPath('status', 'KO');

        $this->assertSame(1, StoreHelper::getSessionCart()->cart_items()->count());
    }

    #[Test]
    public function the_order_notification_has_no_public_preview(): void
    {
        $order = $this->placedOrder();
        Auth::logout();

        $this->get('/order/mailable/'.$order->token)->assertRedirect(url_locale('/'));
    }

    /**
     * Places a bank transfer Order for a logged-in customer with two lines in the Cart.
     */
    private function placedOrder(): Order
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->createCartItemWithOutMeta();
        $this->createCartItemWithOutMeta();
        $address = Address::factory()->create(['country_id' => Country::factory()->create()->id, 'user_id' => $user->id]);
        $cart = StoreHelper::getSessionCart();
        $cart->update([
            'user_id' => $user->id,
            'shipping_address_id' => $address->id,
            'shipping_method_id' => $this->createShippingMethod()->id,
            'payment_method_id' => PaymentMethod::factory()->create(['code' => PaymentMethod::BANK_TRANSFER])->id,
        ]);

        return new BankTransfer($cart)->placeOrder();
    }
}
