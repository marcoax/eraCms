<?php

namespace App\eraCms\Domain\Store\Wishlist\Action;

use App\eraCms\Domain\Store\Wishlist\Service\UserWishlistService;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Closure;
use Illuminate\Support\Facades\Validator;

class AddItemToWishlist
{
    private Wishlist $wishlist;

    public function __construct(protected User $user)
    {
        $this->wishlist = UserWishlistService::getUserWishlist($user);
    }

    /**
     * Persist a wishlist item after validating the product code; replace its quantity and note if it already exists.
     */
    public function execute($request): WishlistItem
    {
        Validator::make($request, [
            'product_code' => [
                static function (string $_attribute, mixed $value, Closure $fail): void {
                    if (! $value || ! Product::where('code', $value)->exists()) {
                        $fail(__('store.alerts.add_fail'));
                    }
                },
            ],
        ])->validate();

        $quantity = data_get($request, 'quantity', 1);

        $wishlist_item = WishlistItem::firstOrCreate([
            'wishlist_id' => $this->wishlist->id,
            'product_code' => $request['product_code'],
            'product_variant_id' => data_get($request, 'product_variant_id'),
        ]);

        $wishlist_item->update(['note' => data_get($request, 'note'), 'quantity' => $quantity]);

        return $wishlist_item;
    }
}
