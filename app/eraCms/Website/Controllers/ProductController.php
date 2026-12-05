<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Domain\Category\CategoryViewModel;
use App\eraCms\Domain\Product\ProductViewModel;
use App\Http\Controllers\Controller;

class ProductController extends Controller
{
    public function category(string $category_slug = '')
    {
        $slug = $this->resolvePageSlug();

        return new CategoryViewModel($slug)->handle($category_slug);
    }

    /**
     * The product page has no container `Article`: the view model is built without a page slug.
     */
    public function products(string $category_slug, string $product_slug)
    {
        return new ProductViewModel()->handle($product_slug);
    }

    public function resolvePageSlug()
    {
        return array_last(request()->segments());
    }
}
