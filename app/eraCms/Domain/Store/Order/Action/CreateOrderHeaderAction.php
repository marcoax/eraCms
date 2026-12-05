<?php

namespace App\eraCms\Domain\Store\Order\Action;

use App\eraCms\Domain\Store\Cart\CheckoutQuote;
use App\Models\Cart;
use App\Models\Order;
use Illuminate\Support\Str;

readonly class CreateOrderHeaderAction
{
    public function __construct(private Cart $cart, private CheckoutQuote $quote) {}

    /**
     * Persist the order header from the cart and its already validated Quote.
     * Runs inside the caller's transaction.
     */
    public function execute(): Order
    {
        $cart = $this->cart;
        $quote = $this->quote;

        $billing_address_id = ($cart->billing_address_id)
            ?: $cart->shipping_address_id;

        return Order::create([
            'user_id' => $cart->user_id,
            'cart_id' => $cart->id,
            'products_cost' => $quote->products,
            'payment_fee' => $quote->paymentFee,
            'shipping_cost' => $quote->shipping ?? 0,
            'shipping_method_id' => $cart->shipping_method_id,
            'shipping_method' => optional($cart->shipping_method)->title,
            'vat_cost' => $quote->tax,
            'total_cost' => $quote->total,
            'billing_address_id' => $billing_address_id,
            'shipping_address_id' => $cart->shipping_address_id,
            'shipping_notes' => $cart->shipping_notes,
            'billing_formatted_address' => optional($cart->display_billing_address)->display('<br>'),
            'shipping_formatted_address' => $cart->shipping_address->display('<br>'),
            'discount_amount' => $quote->discount,
            'discount_code' => $quote->discount > 0 ? $cart->discount_code : null,
            'token' => Str::random(32),
            'notes' => $cart->notes,
            'reference' => Order::generateReference(),
            'status_id' => Order::ORDER_STATUS_SENT,
        ]);
    }
}
