<?php

namespace App\eraCms\Domain\Store\Wishlist\Service;

use App\Models\User;
use App\Models\Wishlist;

class UserWishlistService
{
    public static function getUserWishlist(User $user)
    {
        $wishlist = $user->activeWishlist();

        return ($wishlist) ?: self::createUserWishlist($user);
    }

    public static function createUserWishlist(User $user, ?string $title = '')
    {
        return Wishlist::create(
            [
                'user_id' => $user->id,
                'company_id' => $user->id,
                'active' => 1,
                'title' => $title,
            ]
        );
    }
}
