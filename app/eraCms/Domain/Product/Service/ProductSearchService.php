<?php

namespace App\eraCms\Domain\Product\Service;

use App\eraCms\Domain\Product\Service\Filters\FilterByCategory;
use App\eraCms\Domain\Product\Service\Filters\FilterByManufacturer;
use App\eraCms\Domain\Product\Service\Filters\FilterByPrice;
use App\eraCms\Domain\Product\Service\Filters\FilterOnSale;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProductSearchService
{
    use MultiWordsSearcher;

    public function execute(Collection $search_parameters)
    {
        $word = $search_parameters->get('word');
        $word = is_string($word) ? $word : '';
        $pattern = '%'.$word.'%';

        return Product::query()
            ->with('category')
            ->where(fn (Builder $query) => $query
                ->translation('title', $pattern, app()->getLocale())
                ->when($word !== '', fn (Builder $query) => $query->orWhere('products.code', 'LIKE', $pattern)))
            ->active_products()
            ->visibleForStore()
            ->pipe(new FilterByManufacturer($search_parameters->get('manufacturer')))
            ->pipe(new FilterOnSale($search_parameters->get('on_sale')))
            ->pipe(new FilterByPrice($search_parameters->get('price')))
            ->pipe(new FilterByCategory($search_parameters->get('category')))
            ->orderBy('products.id');
    }
}
