<?php

namespace App\View\Components\Website\Carousels;

use App\Models\Product;
use Illuminate\View\View;

class ProductCarousel extends Carousel
{
    public $item;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($item)
    {
        $this->item = $item;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        return view('components.website.carousels.product-carousel');
    }

    public function carousel_items($limit = 4)
    {
        return $this->carousel_items = Product::published()->visibleOnWebsite()->inRandomOrder()->limit($limit)->get();
    }
}
