<?php

namespace App\eraCms\Domain\Newsletter\Action;

abstract class SubscribeNewsletter
{
    public array $attributes_bag = [];

    protected function addLocale(): static
    {
        $this->attributes_bag['locale'] = app()->getLocale();

        return $this;
    }
}
