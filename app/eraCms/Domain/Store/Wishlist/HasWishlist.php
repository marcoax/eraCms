<?php

namespace App\eraCms\Domain\Store\Wishlist;

use App\Models\Wishlist;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait HasWishlist
{
    public function wishlist(): HasOne
    {
        return $this->hasOne(Wishlist::class);
    }

    public function activeWishlist()
    {
        return $this->wishlist()->where('active', 1)->first();
    }
}
