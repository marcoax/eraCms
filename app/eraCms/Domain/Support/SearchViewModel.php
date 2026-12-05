<?php

namespace App\eraCms\Domain\Support;

use App\eraCms\Domain\Store\Features as StoreFeatures;
use App\eraCms\Domain\Store\StoreHelper;
use App\eraCms\Domain\Website\WebsiteViewModel;
use App\eraCms\Resources\CartItemResource;
use App\eraCms\SeoTools\PageMeta;
use App\Models\Category;
use Illuminate\View\View;

class SearchViewModel extends WebsiteViewModel
{
    public function index(): View
    {
        $article = $this->getCurrentPage();
        $categories = Category::sorted()->get()->map->only(['id', 'title']);
        $storeEnabled = StoreFeatures::isStoreEnabled();
        PageMeta::apply($article);

        return view('website.search', [
            'article' => $article,
            'categories' => $categories,
            'storeEnabled' => $storeEnabled,
            'showPrices' => StoreFeatures::showPrice(),
            'cartItems' => $storeEnabled ? StoreHelper::getCartItems()->map(fn (CartItemResource $item): array => [
                'id' => $item->id,
                'code' => $item->code,
                'quantity' => $item->quantity,
            ]) : [],
        ]);
    }
}
