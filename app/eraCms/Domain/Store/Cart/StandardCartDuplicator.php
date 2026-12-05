<?php

namespace App\eraCms\Domain\Store\Cart;

use App\eraCms\Domain\Store\Contracts\CartDuplicator;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\Cart;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\ValidationException;

class StandardCartDuplicator implements CartDuplicator
{
    private MessageBag $errorMessages;

    private Cart $cart;

    public function __construct(Cart $cart)
    {
        $this->cart = $cart;
    }

    public function duplicateCart(): bool
    {
        if ($this->cart->isEmpty()) {
            return false;
        }
        $this->errorMessages = new MessageBag;

        return $this->duplicate();
    }

    protected function duplicate(): bool
    {
        foreach ($this->cart->cart_items as $_item) {
            if ($_item->product?->isPurchasable()) {
                try {
                    StoreHelper::cartItemAdd($_item->only(
                        'product_id',
                        'product_variant_id',
                        'quantity',
                    ));
                } catch (ValidationException) {
                    $this->errorMessages->add('cart', $_item->product->code.' - '.$_item->product->title);
                }
            } else {
                $this->errorMessages->add('cart', $_item->product?->code.' - '.$_item->product?->title);
            }
        }
        $this->setDuplicationErrorsMessage();

        return true;
    }

    /**
     * Flashed as a list of lines: the notification view escapes each one.
     */
    protected function setDuplicationErrorsMessage()
    {
        if (! $this->errorMessages->isEmpty()) {
            session()->flash('error', [
                __('store.alerts.order_duplicate_warning'),
                ...$this->errorMessages->get('cart'),
            ]);
        }
    }
}
