<?php

namespace App\View\Components\Website\Categories;

use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

class Index extends Component
{
    /**
     * @var Collection<int, Category> sorted categories, each with the `products_count` shown on the website
     */
    public Collection $categories;

    public function __construct()
    {
        $this->categories = Category::published()
            ->withCount(['products' => fn ($products) => $products->published()->visibleOnWebsite()])
            ->get();
    }

    public function render(): View
    {
        return view('components.website.categories.index');
    }
}
