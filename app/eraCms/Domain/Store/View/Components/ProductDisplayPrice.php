<?php

namespace App\eraCms\Domain\Store\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ProductDisplayPrice extends Component
{
    public $product;

    public $type;

    /**
     * @return void
     */
    public function __construct($product, $type)
    {
        $this->product = $product;
        $this->type = $type;
    }

    /**
     * @return View|\Closure|string
     */
    public function render()
    {
        return view('eracms_store::product.price-display');
    }
}
