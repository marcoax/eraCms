<?php

namespace App\eraCms\Domain\Store;

trait OrderNotificationPresenter
{
    public function newOrderEmailSubject(): string
    {
        return config('app.name').' - '.__('store.order.order').' N. '.$this->reference;
    }
}
