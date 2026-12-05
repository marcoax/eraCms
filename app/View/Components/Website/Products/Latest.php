<?php

namespace App\View\Components\Website\Products;

use App\Models\Product;
use Illuminate\View\Component;
use Illuminate\View\View;

class Latest extends Component
{
    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        return view('components.website.products.latest');
    }

    public function products($limit = 20)
    {
        return Product::published()->visibleOnWebsite()->inRandomOrder()->limit($limit)->with('price_rules')->get();
    }
}
