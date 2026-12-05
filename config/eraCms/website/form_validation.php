<?php

return [
    'contacts' => [
        'name' => 'required',
        'surname' => 'required',
        'message' => 'required',
        'privacy' => 'required',
        'phone' => 'sometimes|required',
        'email' => 'required|Between:3,64|Email',
        'subject' => 'required',
        'request_product_id' => 'sometimes|exists:products,id',
        'captcha_token' => ['recaptcha'],
    ],
    'newsletter' => [
        'email' => 'required|Between:3,64|Email|unique:newsletters',
        'privacy' => ['required', 'boolean'],
    ],
    'cart-item-add' => [
        'product_id' => 'required',
        'quantity' => 'required|integer|min:1',
    ],
    'cart-item-remove' => [
        'id' => 'required',
    ],
    'cart-item-update' => [
        'id' => 'required',
        'quantity' => 'required|integer|min:1',
    ],
    'cart-item-update-stepper' => [
        'id' => 'required',
        'quantity' => 'required|integer|min:1',
        'action' => 'required|string|in:increment,decrement',
    ],
    'order-submit' => [
        'cart_id' => 'required|numeric',
        'billing_address_id' => 'required|numeric',
        'shipping_address_id' => 'numeric',
    ],
    'order-payment' => [
        'order_id' => 'required|numeric',
        'payment_method_id' => 'required|numeric',
    ],
    'validate-coupon' => [
        'code' => 'required|exists:discounts,code',
    ],
];
