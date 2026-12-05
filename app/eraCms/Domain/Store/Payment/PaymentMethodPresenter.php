<?php

namespace App\eraCms\Domain\Store\Payment;

trait PaymentMethodPresenter
{
    public function hasFee()
    {
        return $this->fee ?? false;
    }

    public function isBankTransfer(): bool
    {
        return $this->code === static::BANK_TRANSFER;
    }
}
