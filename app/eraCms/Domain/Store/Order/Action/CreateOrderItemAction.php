<?php

namespace App\eraCms\Domain\Store\Order\Action;

use App\eraCms\Domain\Store\PriceRules\Service\PriceRuleReductions;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;

readonly class CreateOrderItemAction
{
    public function __construct(private Order $order, private CartItem $cartItem, private PriceRuleReductions $reductions) {}

    /**
     * Persist one order item (order line) from a cart item, at the customer price.
     * Runs inside the caller's transaction. reduction_amount is the Price Rule
     * reduction of the whole line, as computed by PriceRuleReductions, and
     * reduction_label the label of the rule behind it, null when none; total_price
     * is price x quantity less it, and final_price the resulting unit price,
     * informative only.
     */
    public function execute(): OrderItem
    {
        $item = $this->cartItem;
        $price = $item->price;
        $quantity = ($item->quantity) ?: 1;
        $reduction_amount = $this->reductions->forCartItem($item);
        $total_price = $this->reductions->lineTotalFor($item);
        $final_price = round($total_price / $quantity, 3);

        return OrderItem::create([
            'order_id' => $this->order->id,
            'product_id' => $item->product_id,
            'product_variant_id' => $item->product_variant_id,
            'product_title' => $item->display_label,
            'product_description' => $item->code.' '.$item->display_label,
            'quantity' => $item->quantity,
            'cartitem_id' => $item->id,
            'price' => $price,
            'reduction_amount' => $reduction_amount,
            'reduction_label' => $this->reductions->ruleForCartItem($item)?->reduction_label,
            'final_price' => $final_price,
            'total_price' => $total_price,
        ]);
    }
}
