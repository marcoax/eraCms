<?php

namespace App\eraCms\Domain\Store\Cart;

trait CartActionTrait
{
    public function updateCartAddress($address_field, $address_id)
    {
        $this->update([$address_field => $address_id]);
    }

    public function addShippingMethod($shipping_method_id)
    {
        $this->update(['shipping_method_id' => $shipping_method_id]);

        return $this;
    }

    public function addPaymentMethod($payment_method_id): static
    {
        $this->update(['payment_method_id' => $payment_method_id]);

        return $this;
    }

    /**
     * @return $this
     */
    public function add_payment_and_shipment($data): static
    {
        $this
            ->addPaymentMethod(data_get($data, 'payment_method_id'))
            ->addShippingMethod(data_get($data, 'shipping_method_id', null));
        $this->update(['shipping_notes' => data_get($data, 'shipping_notes', null)]);

        return $this;
    }

    public function set_status(CartStatus $status): bool
    {
        return $this->update(['status' => $status->value]);
    }

    public function markAsDisabled(): bool
    {
        return $this->set_status(CartStatus::Disabled);
    }

    public function markAsSent(): bool
    {
        return $this->set_status(CartStatus::Sent);
    }
}
