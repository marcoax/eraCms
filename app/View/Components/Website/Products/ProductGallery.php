<?php

namespace App\View\Components\Website\Products;

use App\View\Components\Website\Media\MediaCarousel;
use Illuminate\Contracts\View\View;

class ProductGallery extends MediaCarousel
{
    public function __construct(public $item, public string $config, public string $carousel_identifier = 'product-gallery') {}

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        return ($this->item->hasGallery())
            ? view('components.website.products.product-gallery')
            : view('components.website.products.product-image');
    }

    public function gallery($limit = 0)
    {
        return $this->item->gallery()->sorted()->get();
    }
}
