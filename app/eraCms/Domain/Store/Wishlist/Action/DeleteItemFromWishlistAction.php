<?php

namespace App\eraCms\Domain\Store\Wishlist\Action;

use App\Models\Wishlist;
use App\Models\WishlistItem;

class DeleteItemFromWishlistAction
{
    public function __construct(protected Wishlist $wishlist) {}

    /**
     * Delete only an item owned by this wishlist; return false for an absent or foreign item.
     */
    public function execute(int $item_id): bool
    {
        $item = WishlistItem::find($item_id);
        if ($item && $item->wishlist_id == $this->wishlist->id) {
            return $item->delete();
        }

        return false;
    }
}
