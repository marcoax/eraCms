<?php

namespace App\eraCms\Domain\Store\Order\Action;

use App\eraCms\Domain\Store\Cart\Action\DisableUserAbandonmentCartAction;
use App\eraCms\Domain\Store\Cart\CartStatus;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\Domain\Store\Payment\Action\CreatePaymentAction;
use App\eraCms\Domain\Store\PriceRules\Service\PriceRuleReductions;
use App\Models\Cart;
use App\Models\Order;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

readonly class CreateOrderAction
{
    public function __construct(private Cart $cart) {}

    /**
     * Place the cart's order atomically: order, items, the local payment record when
     * $payment is given, and the cart transition commit together. A newly placed order
     * also disables the cart owner's other New carts, whoever is logged in. A cart that
     * already has an order resolves to it. The session cart is cleared only after commit, and
     * only a newly placed order sends its Order Notification. A failing mail is reported,
     * never thrown, and leaves the order unnotified: the order is already placed.
     *
     * The order is built from the cart as re-read under the lock. With $quotedTotal,
     * a Quote total that differs from it places nothing. The applied coupon row is locked
     * right after the cart, before the first plain read fixes the transaction snapshot, so
     * its usage count sees orders committed meanwhile: a coupon spent meanwhile drops its
     * discount and fails that check.
     *
     * $capture charges an online payment inside the transaction, after the Quote checks and
     * before the order is written, and returns the attributes of the local payment record.
     * If it throws, nothing is placed. See docs/adr/0003-capture-payment-inside-order-transaction.md.
     *
     * @param  array<string, mixed>|null  $payment
     * @param  (Closure(): array<string, mixed>)|null  $capture
     *
     * @throws \Throwable
     */
    public function execute(?array $payment = null, ?float $quotedTotal = null, ?Closure $capture = null): Order
    {
        $order = DB::transaction(function () use ($payment, $quotedTotal, $capture) {
            $cart = Cart::whereKey($this->cart->id)->lockForUpdate()->first();
            if ($cart->discount_code) {
                $cart->discount()->lockForUpdate()->first();
            }

            return Order::where('cart_id', $this->cart->id)->first()
                ?? $this->createOrder($cart, $payment, $quotedTotal, $capture);
        });

        StoreHelper::forgetSessionCart();

        if ($order->wasRecentlyCreated) {
            rescue(function () use ($order): void {
                new SendOrderNotificationAction($order)->execute();
            });
        }

        return $order;
    }

    /**
     * @param  array<string, mixed>|null  $payment
     * @param  (Closure(): array<string, mixed>)|null  $capture
     */
    private function createOrder(Cart $cart, ?array $payment, ?float $quotedTotal, ?Closure $capture): Order
    {
        $quote = $cart->quote();
        if ($quote->shippingRefusal !== null) {
            throw ValidationException::withMessages(['shipping' => $quote->shippingRefusal]);
        }
        if ($quotedTotal !== null && $quote->total !== $quotedTotal) {
            throw ValidationException::withMessages(['total' => __('store.alerts.total_changed')]);
        }
        if ($capture !== null) {
            $payment = $capture();
        }

        $order = new CreateOrderHeaderAction($cart, $quote)->execute();

        $reductions = PriceRuleReductions::of($cart->cart_items);
        foreach ($cart->cart_items as $cartItem) {
            new CreateOrderItemAction($order, $cartItem, $reductions)->execute();
        }

        new DisableUserAbandonmentCartAction($cart->user)->execute();

        if ($payment !== null) {
            new CreatePaymentAction()->handle($order->id, $cart->payment_method_id, $payment);
        }

        $cart->status = CartStatus::Sent->value;
        $cart->save();

        return $order;
    }
}
