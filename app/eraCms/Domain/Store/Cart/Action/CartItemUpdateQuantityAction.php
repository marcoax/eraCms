<?php

namespace App\eraCms\Domain\Store\Cart\Action;

use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CartItemUpdateQuantityAction
{
    protected ?CartItem $cart_item = null;

    public function __construct(protected Cart $cart) {}

    /**
     * @param  mixed  $quantity  raw input: an int type would let PHP truncate "2.5" to 2 before validation
     * @param  mixed  $action  raw input, validated as increment|decrement
     *
     * @throws ValidationException
     * @throws ModelNotFoundException
     */
    public function execute(int $cart_item_id, mixed $quantity, mixed $action = 'increment'): void
    {
        Validator::make(['quantity' => $quantity, 'action' => $action], [
            'quantity' => ['required', 'integer', 'min:1'],
            'action' => ['required', 'string', 'in:increment,decrement'],
        ])->validate();

        $this->cart_item = $this->findCartItem($cart_item_id);
        if (! $this->cart_item) {
            throw new ModelNotFoundException()->setModel(CartItem::class, [$cart_item_id]);
        }
        $this->update(quantity: (int) $quantity, action: $action);
    }

    /**
     * A decrement to <= 0, or from the line's minimum, deletes the line; any other result is corrected
     * to the line's order limits, so a decrement below the minimum stops at it first.
     */
    protected function update(int $quantity, string $action): true
    {
        $change = $action == 'decrement' ? -$quantity : $quantity;
        if (StoreHelper::changeItemQuantity($this->cart_item, $change) === 0) {
            $this->cart->setRelation('cart_items', $this->cart->cart_items->except([$this->cart_item->id]));
        }

        return true;
    }

    protected function findCartItem(int $cart_item_id): ?CartItem
    {
        return StoreHelper::loadCartItems($this->cart)->find($cart_item_id);
    }
}
