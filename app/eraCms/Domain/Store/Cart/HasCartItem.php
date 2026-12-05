<?php

namespace App\eraCms\Domain\Store\Cart;

use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasCartItem
{
    protected function displayLabel(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $this->item->display_label
        );
    }

    protected function fullTitle(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $this->item->code.' -'.$this->item->display_label
        );
    }

    protected function price(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $this->item->price
        );
    }

    protected function code(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $this->item->code
        );
    }

    protected function imageUrl(): Attribute
    {
        return new Attribute(
            get: fn ($value) => ($this->item->image_url) ?: $this->product->image_url
        );
    }

    protected function imageThumbUrl(): Attribute
    {
        return new Attribute(
            get: fn ($value) => ($this->item->image_thumb_url) ?: $this->product->image_thumb_url
        );
    }

    protected function item(): Attribute
    {
        return new Attribute(
            get: fn ($value) => ($this->variant) ?: $this->product
        );
    }
}
