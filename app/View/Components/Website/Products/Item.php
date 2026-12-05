<?php

namespace App\View\Components\Website\Products;

use App\Models\Product;
use Illuminate\View\Component;
use Illuminate\View\View;

class Item extends Component
{
    public ?string $imageUrl;

    public ?string $imageSrcset;

    public function __construct(public Product $product)
    {
        ['src' => $this->imageUrl, 'srcset' => $this->imageSrcset] = $product->catalogCardImages();
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        return view('components.website.products.item');
    }
}
