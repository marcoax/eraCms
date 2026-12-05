<?php

namespace App\eraCms\Domain\Store\View\Components;

use App\eraCms\Domain\Store\Cart\CheckoutQuote;
use App\eraCms\Domain\Store\PriceRules\Service\PriceRuleReductions;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

class CartProductsWidget extends Component
{
    public Cart $cart;

    /** @var Collection<int, CartItem> */
    public Collection $items;

    public PriceRuleReductions $reductions;

    public CheckoutQuote $quote;

    public int $itemQuantity;

    public function __construct(Cart $cart)
    {
        $this->cart = $cart;
        $this->items = StoreHelper::loadCartItems($cart);
        $this->reductions = PriceRuleReductions::of($this->items);
        $this->quote = $cart->quote();
        $this->itemQuantity = $this->items->sum('quantity');
    }

    public function render(): View
    {
        return view('eracms_store::cart.products_widget');
    }
}
