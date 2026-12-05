<?php

namespace App\eraCms\Domain\Product;

use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\eraCms\Domain\Website\WebsiteViewModel;
use App\eraCms\SeoTools\PageMeta;
use App\Models\Product;

class ProductViewModel extends WebsiteViewModel
{
    public function show(string $slug)
    {
        $product = Product::query()
            ->published()
            ->visibleOnWebsite()
            ->translation('slug', $slug, app()->getLocale())
            ->first();
        $article = $this->getCurrentPage();
        if ($product) {
            $category = $product->category;
            $locale_article = $product;
            PageMeta::apply($product);
            $productTemplate = $this->resolveTemplate();
            $storeEnabled = StoreFeatures::isStoreEnabled();
            $wishlistEnabled = StoreFeatures::hasWishlist();
            $relatedProducts = Product::query()
                ->where('category_id', $product->category_id)
                ->published()
                ->visibleOnWebsite()
                ->whereKeyNot($product->getKey())
                ->orderBy('sort')
                ->with('price_rules')
                ->limit(config('eraCms.website.option.catalog.related_products'))
                ->get();

            return view($productTemplate, compact('article', 'product', 'category', 'locale_article', 'relatedProducts', 'storeEnabled', 'wishlistEnabled') + $this->catalogBreadcrumb());
        }

        return $this->handleMissingPage();
    }

    protected function resolveTemplate(): string
    {
        return (StoreFeatures::getAdvancedProductTemplate()) ?: 'website.product';
    }
}
