<?php

namespace App\eraCms\Domain\Contact;

use App\eraCms\Domain\Website\WebsiteViewModel;
use App\eraCms\Resources\MapLocationResource;
use App\eraCms\SeoTools\PageMeta;
use App\Models\Article;
use App\Models\Location;
use App\Models\Product;
use Illuminate\View\View;

class ContactViewModel extends WebsiteViewModel
{
    public function show(): View
    {
        $article = Article::published()->whereTranslation('slug', trans('routes.contacts'), app()->getLocale())->first();
        PageMeta::apply($article);
        $parameter = request()->get('product_id');

        $locations = MapLocationResource::collection(Location::query()->active()->get());

        if ($parameter && ! is_array($parameter)) {
            $product = Product::findOrFail($parameter);

            return view('website.contacts', ['product' => $product, 'article' => $article, 'locations' => $locations]);
        }

        return view('website.contacts', ['article' => $article, 'locations' => $locations]);
    }
}
