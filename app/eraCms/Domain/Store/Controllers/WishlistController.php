<?php

namespace App\eraCms\Domain\Store\Controllers;

use App\eraCms\Domain\Store\Wishlist\Resources\WishlistItemsResource;
use App\eraCms\Domain\Store\Wishlist\Service\UserWishlistService;
use App\Http\Controllers\Controller;
use App\Models\Article;

class WishlistController extends Controller
{
    public function index()
    {
        $article = Article::findBySlug('wishlist', app()->getLocale());
        $wishlist = UserWishlistService::getUserWishlist(auth_user());
        $wishlist_items = WishlistItemsResource::collection($wishlist->items);

        return view('eracms_store::wishlist.index', compact('article', 'wishlist_items'));
    }
}
