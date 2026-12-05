<?php

namespace App\eraCms\Domain\Store\Cart\Action;

use App\Models\Cart;

class UpdateCartAddressAction
{
    public function __construct(private Cart $cart) {}

    public function execute($request)
    {
        $shipping_address = new AddAddressToCartAction($this->cart)->handle($request);
        $this->cart->updateCartAddress('shipping_address_id', $shipping_address->id);
        if ($request->has('shippingAsBilling')) {
            $billing_address = new AddAddressToCartAction($this->cart)->handle($request, 'billing');
            $this->cart->updateCartAddress('billing_address_id', $billing_address->id);
        } else {
            $this->cart->updateCartAddress('billing_address_id', null);
        }
    }
}
