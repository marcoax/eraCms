<?php

namespace App\eraCms\Domain\Product;

use App\eraCms\Tools\Media\ImageStorage;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait ProductVariantPresenter
{
    /** Whether the variant can go into a cart: active, available for order, and in stock. */
    public function isOrderable(): bool
    {
        return (int) $this->is_active === 1
            && (int) $this->available_for_order === 1
            && $this->quantity > 0;
    }

    protected function imageUrl(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $this->hasImageFile() ? era_image_url($this->image, config('eraCms.image.large'), $this->getMediaFolder()) : '',
        );
    }

    /**
     * A variant without its own image file falls back to the product image on the
     * website; a stale filename must not shadow it with the placeholder.
     */
    public function hasImageFile(): bool
    {
        return filled($this->image) && ImageStorage::fromConfig()->sourceExists($this->image, $this->getMediaFolder());
    }

    public function getThumbImage()
    {
        return era_image_url($this->image, config('eraCms.image.small'), $this->getMediaFolder());
    }

    protected function imageThumbUrl(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $this->hasImageFile() ? url($this->getThumbImage()) : ''
        );
    }

    protected function title(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $this->display_label
        );
    }
}
