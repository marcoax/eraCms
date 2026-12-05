<?php

namespace App\eraCms\Domain\Store\Cart\Action;

use App\Models\Address;
use App\Models\Cart;

class AddAddressToCartAction
{
    private $type;

    private $model;

    public function __construct(private Cart $cart) {}

    public function handle($data, $type = 'shipping')
    {
        $this->type = $type;
        $this->model = $this->getAddress();

        foreach ($this->model->getFillable() as $field) {
            $request_field = $this->getRequestField($field);
            if ($data->has($request_field)) {
                $this->model->$field = $data->get($request_field);
            }
            $this->model->user_id = $this->cart->user_id;
        }
        $this->model->save();

        return $this->model;
    }

    public function getAddress()
    {
        return Address::firstOrCreate(['id' => $this->cart->{$this->type.'_address_id'}]);
    }

    public function getRequestField($field)
    {
        return ($this->type == 'shipping') ? $field : $this->type.'_'.$field;
    }
}
